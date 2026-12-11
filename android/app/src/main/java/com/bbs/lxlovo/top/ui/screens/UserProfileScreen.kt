package com.bbs.lxlovo.top.ui.screens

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
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.ArrowBack
import androidx.compose.material.icons.outlined.Favorite
import androidx.compose.material.icons.outlined.FavoriteBorder
import androidx.compose.material.icons.outlined.Flag
import androidx.compose.material.icons.outlined.MailOutline
import androidx.compose.material.icons.outlined.MoreVert
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilledTonalButton
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.UserPage
import com.bbs.lxlovo.top.ui.BoardPill
import com.bbs.lxlovo.top.ui.EmailVerifiedChip
import com.bbs.lxlovo.top.ui.EmptyBox
import android.app.DownloadManager
import android.content.Context
import android.net.Uri
import android.os.Environment
import android.widget.Toast
import androidx.compose.ui.platform.LocalContext
import com.bbs.lxlovo.top.ui.ImagePreviewDialog
import com.bbs.lxlovo.top.ui.ErrorBox
import com.bbs.lxlovo.top.ui.LxlovoAvatar
import com.bbs.lxlovo.top.ui.LoadingBox
import com.bbs.lxlovo.top.ui.PostCard
import com.bbs.lxlovo.top.ui.ReportDialog
import com.bbs.lxlovo.top.ui.SectionHeader
import com.bbs.lxlovo.top.ui.UserBadges
import com.bbs.lxlovo.top.ui.VipBadge
import com.bbs.lxlovo.top.ui.vipNameColor
import com.bbs.lxlovo.top.ui.formatChineseDate
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun UserProfileScreen(
    api: ApiClient,
    userId: Int,
    currentUserId: Int?,
    onBack: () -> Unit,
    onPostClick: (Int) -> Unit,
    onMessage: (Int) -> Unit,
    onLogin: () -> Unit,
    onOpenFollows: (Int, String) -> Unit,
    onUserClick: (Int) -> Unit = {},
) {
    val scope = rememberCoroutineScope()
    val context = LocalContext.current
    var avatarPreview by remember { mutableStateOf<String?>(null) }
    var data by remember { mutableStateOf<UserPage?>(null) }
    var loading by remember { mutableStateOf(true) }
    var apps by remember { mutableStateOf<List<com.bbs.lxlovo.top.data.StoreApp>>(emptyList()) }
    var error by remember { mutableStateOf<String?>(null) }
    var following by remember { mutableStateOf(false) }
    var followersCount by remember { mutableStateOf(0) }
    var followingCount by remember { mutableStateOf(0) }
    var followBusy by remember { mutableStateOf(false) }
    var followError by remember { mutableStateOf<String?>(null) }
    var menuOpen by remember { mutableStateOf(false) }
    var reportOpen by remember { mutableStateOf(false) }
    var likeBusy by remember { mutableStateOf(false) }
    var likeRemaining by remember { mutableStateOf(-1) }
    var likeTotal by remember { mutableStateOf(0) }
    var likedByMe by remember { mutableStateOf(false) }
    var likeMessage by remember { mutableStateOf<String?>(null) }

    LaunchedEffect(userId) {
        loading = true
        runCatching { api.storeUserApps(userId) }.onSuccess { apps = it }
        error = null
        followError = null
        likeMessage = null
        try {
            val page = api.user(userId)
            data = page
            following = page.user.isFollowing
            followersCount = page.user.followersCount
            followingCount = page.user.followingCount
            likeRemaining = page.likeRemaining
            likeTotal = page.likeTotal
            likedByMe = page.liked
        } catch (exception: Exception) {
            error = exception.message ?: "用户资料加载失败。"
        } finally {
            loading = false
        }
    }

    fun likeProfile() {
        val page = data ?: return
        if (currentUserId == null) {
            onLogin()
            return
        }
        if (likeBusy) return
        likeBusy = true
        likeMessage = null
        scope.launch {
            try {
                val result = api.likeProfile(page.user.id)
                if (result.remaining >= 0) likeRemaining = result.remaining
                likeTotal = if (result.total > 0) result.total else likeTotal + 1
                likedByMe = result.active || likedByMe
                likeMessage = result.message.ifBlank { "点赞成功" }
            } catch (exception: Exception) {
                likeMessage = exception.message ?: "点赞失败，请稍后再试。"
            } finally {
                likeBusy = false
            }
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text(data?.user?.username ?: "用户") },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.Outlined.ArrowBack, contentDescription = "返回")
                    }
                },
                actions = {
                    Box {
                        IconButton(onClick = { menuOpen = true }) {
                            Icon(Icons.Outlined.MoreVert, contentDescription = "更多")
                        }
                        DropdownMenu(expanded = menuOpen, onDismissRequest = { menuOpen = false }) {
                            DropdownMenuItem(
                                text = { Text("举报用户") },
                                leadingIcon = { Icon(Icons.Outlined.Flag, contentDescription = null) },
                                onClick = {
                                    menuOpen = false
                                    if (currentUserId == null) onLogin() else reportOpen = true
                                },
                            )
                        }
                    }
                },
            )
        },
    ) { padding ->
        when {
            loading && data == null -> LoadingBox(Modifier.padding(padding))
            error != null && data == null -> Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                ErrorBox(error!!)
            }
            data == null -> EmptyBox("用户不存在", Modifier.padding(padding))
            else -> {
                val page = data!!
                LazyColumn(
                    modifier = Modifier.fillMaxSize().padding(padding),
                    contentPadding = PaddingValues(start = 16.dp, end = 16.dp, top = 12.dp, bottom = 24.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp),
                ) {
                    item {
                        Card(
                            modifier = Modifier.fillMaxWidth(),
                            shape = RoundedCornerShape(26.dp),
                            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.primaryContainer),
                        ) {
                            Column(modifier = Modifier.padding(20.dp)) {
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    LxlovoAvatar(page.user, 76, Modifier.clickable { avatarPreview = page.user.avatarUrl })
                                    Spacer(Modifier.width(16.dp))
                                    Column(modifier = Modifier.weight(1f)) {
                                        Row(verticalAlignment = Alignment.CenterVertically) {
                                            Text(
                                                page.user.username,
                                                style = MaterialTheme.typography.headlineSmall,
                                                fontWeight = FontWeight.ExtraBold,
                                                color = vipNameColor(page.user) ?: MaterialTheme.colorScheme.onSurface,
                                            )
                                            if (page.user.vipActive) {
                                                Spacer(Modifier.width(6.dp))
                                                VipBadge(page.user)
                                            }
                                            Spacer(Modifier.width(8.dp))
                                            BoardPill("Lv.${page.user.level}", page.user.levelColor)
                                        }
                                        Row(verticalAlignment = Alignment.CenterVertically) {
                                            Text(
                                                "ID ${page.user.id}",
                                                style = MaterialTheme.typography.labelSmall,
                                                color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.66f),
                                            )
                                            if (page.user.emailVerified) {
                                                Spacer(Modifier.width(6.dp))
                                                EmailVerifiedChip()
                                            }
                                        }
                                        Text(
                                            page.user.levelName,
                                            style = MaterialTheme.typography.labelMedium,
                                            color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.72f),
                                        )
                                        if (!page.user.createdAt.isNullOrBlank()) {
                                            Spacer(Modifier.height(2.dp))
                                            Text(
                                                "加入于 ${formatChineseDate(page.user.createdAt)}",
                                                style = MaterialTheme.typography.labelSmall,
                                                color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.66f),
                                            )
                                        }
                                        Spacer(Modifier.height(6.dp))
                                        UserBadges(page.user, 3)
                                    }
                                }
                                if (page.user.bio.isNotBlank()) {
                                    Spacer(Modifier.height(14.dp))
                                    Text(page.user.bio, style = MaterialTheme.typography.bodyMedium)
                                }
                                Spacer(Modifier.height(14.dp))
                                Row(horizontalArrangement = Arrangement.spacedBy(18.dp)) {
                                    MiniStat("发帖", page.stats.posts)
                                    MiniStat("评论", page.stats.comments)
                                    MiniStatLink("粉丝", followersCount) {
                                        onOpenFollows(page.user.id, "followers")
                                    }
                                    MiniStatLink("关注", followingCount) {
                                        onOpenFollows(page.user.id, "following")
                                    }
                                }
                                if (followError != null) {
                                    Spacer(Modifier.height(6.dp))
                                    Text(
                                        followError!!,
                                        style = MaterialTheme.typography.bodySmall,
                                        color = MaterialTheme.colorScheme.error,
                                    )
                                }
                                Spacer(Modifier.height(14.dp))
                                if (currentUserId == null) {
                                    Button(onClick = onLogin) {
                                        Icon(Icons.Outlined.MailOutline, contentDescription = null, modifier = Modifier.size(18.dp))
                                        Spacer(Modifier.width(6.dp))
                                        Text("登录后互动")
                                    }
                                } else {
                                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                        if (currentUserId != page.user.id) {
                                            Button(
                                                onClick = {
                                                    if (!followBusy) {
                                                        followBusy = true
                                                        followError = null
                                                        scope.launch {
                                                            try {
                                                                following = api.toggleFollow(page.user.id)
                                                                followersCount += if (following) 1 else -1
                                                            } catch (exception: Exception) {
                                                                followError = exception.message ?: "操作失败"
                                                            } finally {
                                                                followBusy = false
                                                            }
                                                        }
                                                    }
                                                },
                                                enabled = !followBusy,
                                            ) {
                                                if (followBusy) {
                                                    CircularProgressIndicator(
                                                        Modifier.size(16.dp),
                                                        strokeWidth = 2.dp,
                                                        color = MaterialTheme.colorScheme.onPrimary,
                                                    )
                                                } else {
                                                    Text(if (following) "已关注" else "关注")
                                                }
                                            }
                                            Button(onClick = { onMessage(page.user.id) }) {
                                                Icon(Icons.Outlined.MailOutline, contentDescription = null, modifier = Modifier.size(18.dp))
                                                Spacer(Modifier.width(6.dp))
                                                Text("发私信")
                                            }
                                        }
                                        FilledTonalButton(
                                            onClick = ::likeProfile,
                                            enabled = !likeBusy,
                                        ) {
                                            if (likeBusy) {
                                                CircularProgressIndicator(Modifier.size(16.dp), strokeWidth = 2.dp)
                                            } else {
                                                Icon(
                                                    if (likedByMe) Icons.Outlined.Favorite else Icons.Outlined.FavoriteBorder,
                                                    contentDescription = null,
                                                    modifier = Modifier.size(17.dp),
                                                )
                                            }
                                            Spacer(Modifier.width(5.dp))
                                            Text("点赞")
                                        }
                                    }
                                    Spacer(Modifier.height(6.dp))
                                    Text(
                                        "共获赞 $likeTotal",
                                        style = MaterialTheme.typography.labelSmall,
                                        color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.7f),
                                    )
                                    if (likeMessage != null) {
                                        Spacer(Modifier.height(6.dp))
                                        Text(
                                            likeMessage!!,
                                            style = MaterialTheme.typography.bodySmall,
                                            color = MaterialTheme.colorScheme.onPrimaryContainer,
                                        )
                                    }
                                }
                            }
                        }
                    }
                    if (apps.isNotEmpty()) {
                        item { SectionHeader("发布的应用") }
                        items(apps, key = { "app-${it.id}" }) { app ->
                            Card(Modifier.fillMaxWidth()) {
                                Row(Modifier.padding(12.dp), verticalAlignment = androidx.compose.ui.Alignment.CenterVertically) {
                                    coil.compose.AsyncImage(app.icon, null, Modifier.size(44.dp))
                                    Column(Modifier.padding(start = 10.dp)) {
                                        Text(app.name, fontWeight = androidx.compose.ui.text.font.FontWeight.Bold)
                                        Text(app.summary, maxLines = 2, style = MaterialTheme.typography.bodySmall)
                                        Text("${app.downloads} 次下载", style = MaterialTheme.typography.labelSmall)
                                    }
                                }
                            }
                        }
                    }
                    item { SectionHeader("发布的文章") }
                    if (page.posts.isEmpty()) {
                        item { EmptyBox("还没有发布文章") }
                    } else {
                        items(page.posts, key = { it.id }) { post ->
                            PostCard(post, { onPostClick(post.id) }, onUserClick)
                        }
                    }
                    if (page.comments.isNotEmpty()) {
                        item { SectionHeader("最近评论") }
                        items(page.comments, key = { "comment-${it.id}" }) { comment ->
                            Card(
                                modifier = Modifier.fillMaxWidth().clickable { onPostClick(comment.postId) },
                                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceContainerLow),
                                shape = RoundedCornerShape(18.dp),
                            ) {
                                Column(modifier = Modifier.padding(14.dp)) {
                                    Text(
                                        "评论于《${comment.postTitle}》",
                                        style = MaterialTheme.typography.labelSmall,
                                        color = MaterialTheme.colorScheme.primary,
                                        maxLines = 1,
                                    )
                                    Spacer(Modifier.height(4.dp))
                                    Text(comment.content, style = MaterialTheme.typography.bodySmall, maxLines = 3)
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    if (reportOpen && data != null) {
        val target = data!!.user
        ReportDialog(
            api = api,
            type = "user",
            targetId = target.id,
            targetName = target.username,
            onDismiss = { reportOpen = false },
        )
    }

    avatarPreview?.let { avatarUrl ->
        ImagePreviewDialog(
            url = avatarUrl,
            onDismiss = { avatarPreview = null },
            onDownload = {
                runCatching {
                    val request = DownloadManager.Request(Uri.parse(avatarUrl))
                        .setTitle("lxlovo avatar")
                        .setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, "lxlovo-avatar-${System.currentTimeMillis()}.jpg")
                    (context.getSystemService(Context.DOWNLOAD_SERVICE) as DownloadManager).enqueue(request)
                    Toast.makeText(context, "头像下载已开始", Toast.LENGTH_SHORT).show()
                }.onFailure {
                    Toast.makeText(context, "下载失败", Toast.LENGTH_SHORT).show()
                }
            },
        )
    }
}

@Composable
private fun MiniStat(label: String, value: Int) {
    Column {
        Text(
            value.toString(),
            style = MaterialTheme.typography.titleMedium,
            fontWeight = FontWeight.ExtraBold,
            color = MaterialTheme.colorScheme.onPrimaryContainer,
        )
        Text(
            label,
            style = MaterialTheme.typography.labelSmall,
            color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.7f),
        )
    }
}

@Composable
private fun MiniStatLink(label: String, value: Int, onClick: () -> Unit) {
    Column(modifier = Modifier.clickable(onClick = onClick)) {
        Text(
            value.toString(),
            style = MaterialTheme.typography.titleMedium,
            fontWeight = FontWeight.ExtraBold,
            color = MaterialTheme.colorScheme.onPrimaryContainer,
        )
        Text(
            label,
            style = MaterialTheme.typography.labelSmall,
            color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.7f),
        )
    }
}
