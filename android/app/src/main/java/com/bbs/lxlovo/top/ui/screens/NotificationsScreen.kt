package com.bbs.lxlovo.top.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.AlternateEmail
import androidx.compose.material.icons.outlined.ArrowBack
import androidx.compose.material.icons.outlined.Block
import androidx.compose.material.icons.outlined.Campaign
import androidx.compose.material.icons.outlined.MailOutline
import androidx.compose.material.icons.outlined.Notifications
import androidx.compose.material.icons.outlined.PersonAdd
import androidx.compose.material.icons.outlined.Verified
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.NotificationItem
import com.bbs.lxlovo.top.data.NotificationPage
import com.bbs.lxlovo.top.ui.EmptyBox
import com.bbs.lxlovo.top.ui.ErrorBox
import com.bbs.lxlovo.top.ui.LxlovoAvatar
import com.bbs.lxlovo.top.ui.LoadingBox
import com.bbs.lxlovo.top.ui.formatTime
import kotlinx.coroutines.launch

/** 与网页端 notify 语义一致：只有互动类通知展示对方头像。 */
private val avatarNotificationTypes = setOf(
    "comment",
    "reply",
    "reply_post",
    "reply_comment",
    "post_reply",
    "comment_reply",
    "like",
    "post_like",
    "comment_like",
    "likes",
    "favorite",
    "post_favorite",
    "favorite_post",
    "favorites",
    "reward",
    "post_reward",
    "reward_post",
    "tip",
)

private fun typeIcon(type: String): androidx.compose.ui.graphics.vector.ImageVector =
    when (type.lowercase()) {
        "mention" -> Icons.Outlined.AlternateEmail
        "message" -> Icons.Outlined.MailOutline
        "system", "announcement", "notice" -> Icons.Outlined.Campaign
        "follow", "follower" -> Icons.Outlined.PersonAdd
        "verify", "certification", "badge" -> Icons.Outlined.Verified
        "ban", "mute", "warning" -> Icons.Outlined.Block
        else -> Icons.Outlined.Notifications
    }

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun NotificationsScreen(
    api: ApiClient,
    onBack: () -> Unit,
    onPostClick: (Int) -> Unit,
    onOpenComment: (Int, Int) -> Unit,
    onMessageClick: (Int) -> Unit,
    onRead: () -> Unit,
) {
    val scope = rememberCoroutineScope()
    var data by remember { mutableStateOf<NotificationPage?>(null) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var key by remember { mutableIntStateOf(0) }
    var selected by remember { mutableStateOf<NotificationItem?>(null) }

    LaunchedEffect(key) {
        loading = data == null
        error = null
        try {
            data = api.notifications(1)
        } catch (exception: Exception) {
            error = exception.message ?: "通知加载失败。"
        } finally {
            loading = false
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("通知") },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.Outlined.ArrowBack, contentDescription = "返回")
                    }
                },
                actions = {
                    TextButton(
                        onClick = {
                            scope.launch {
                                try {
                                    api.markNotificationsRead()
                                    key++
                                    onRead()
                                } catch (exception: Exception) {
                                    error = exception.message
                                }
                            }
                        },
                        enabled = (data?.unread ?: 0) > 0,
                    ) {
                        Text("全部已读")
                    }
                },
            )
        },
    ) { padding ->
        when {
            loading && data == null -> LoadingBox(Modifier.padding(padding))
            error != null && data == null -> Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                ErrorBox(error!!) { key++ }
            }
            data == null || data!!.items.isEmpty() -> EmptyBox("暂无通知", Modifier.fillMaxSize().padding(padding))
            else -> LazyColumn(
                modifier = Modifier.fillMaxSize().padding(padding),
                contentPadding = PaddingValues(vertical = 8.dp),
            ) {
                items(data!!.items, key = { it.id }) { item ->
                    NotificationRow(item) {
                        val postId = item.postId ?: Regex("""[?&]id=(\d+)""").find(item.link)?.groupValues?.getOrNull(1)?.toIntOrNull()
                        val messageUser = Regex("""[?&]with=(\d+)""").find(item.link)?.groupValues?.getOrNull(1)?.toIntOrNull()
                        when {
                            postId != null && item.commentId != null -> onOpenComment(postId, item.commentId)
                            postId != null -> onPostClick(postId)
                            messageUser != null -> onMessageClick(messageUser)
                            item.content.isNotBlank() -> selected = item
                        }
                    }
                }
            }
        }
    }

    selected?.let { item ->
        AlertDialog(
            onDismissRequest = { selected = null },
            title = { Text(item.title.ifBlank { "官方消息" }) },
            text = {
                Text(
                    item.content,
                    modifier = Modifier.verticalScroll(rememberScrollState()),
                )
            },
            confirmButton = {
                TextButton(onClick = { selected = null }) { Text("知道了") }
            },
        )
    }
}

@Composable
private fun NotificationRow(item: NotificationItem, onClick: () -> Unit) {
    val normalizedType = item.type.lowercase()
    val showAvatar = normalizedType in avatarNotificationTypes && item.actorAvatarUrl.isNotBlank()
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick)
            .background(
                if (item.isRead) MaterialTheme.colorScheme.surface
                else MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.32f)
            )
            .padding(horizontal = 16.dp, vertical = 13.dp),
        verticalAlignment = Alignment.Top,
    ) {
        if (showAvatar) {
            LxlovoAvatar(
                com.bbs.lxlovo.top.data.User(
                    username = item.actorName ?: "",
                    avatarUrl = item.actorAvatarUrl,
                ),
                40,
            )
        } else {
            Surface(
                modifier = Modifier.size(40.dp),
                shape = CircleShape,
                color = MaterialTheme.colorScheme.secondaryContainer,
            ) {
                Box(contentAlignment = Alignment.Center) {
                    Icon(
                        typeIcon(normalizedType),
                        contentDescription = null,
                        modifier = Modifier.size(20.dp),
                        tint = MaterialTheme.colorScheme.onSecondaryContainer,
                    )
                }
            }
        }
        Spacer(Modifier.width(12.dp))
        Column(modifier = Modifier.weight(1f)) {
            if (item.title.isNotBlank()) {
                Text(
                    item.title,
                    style = MaterialTheme.typography.titleSmall,
                    fontWeight = FontWeight.Bold,
                )
                Spacer(Modifier.height(2.dp))
            }
            Text(item.message, style = MaterialTheme.typography.bodyMedium)
            Row(verticalAlignment = Alignment.CenterVertically) {
                if (showAvatar && !item.actorName.isNullOrBlank()) {
                    Text(
                        item.actorName,
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.primary,
                    )
                    Spacer(Modifier.width(8.dp))
                }
                Text(
                    formatTime(item.createdAt),
                    style = MaterialTheme.typography.labelSmall,
                    color = MaterialTheme.colorScheme.outline,
                )
                if (!item.isRead) {
                    Spacer(Modifier.width(8.dp))
                    Surface(
                        shape = RoundedCornerShape(50),
                        color = MaterialTheme.colorScheme.primary,
                    ) {
                        Text(
                            "未读",
                            modifier = Modifier.padding(horizontal = 6.dp, vertical = 1.dp),
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.onPrimary,
                        )
                    }
                }
                if (normalizedType.contains("reply") && item.postId != null) {
                    Spacer(Modifier.width(8.dp))
                    TextButton(onClick = onClick, contentPadding = PaddingValues(horizontal = 4.dp)) {
                        Text("查看文章", style = MaterialTheme.typography.labelSmall)
                    }
                }
            }
        }
    }
}
