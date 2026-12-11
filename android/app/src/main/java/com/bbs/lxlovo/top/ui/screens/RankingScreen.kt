package com.bbs.lxlovo.top.ui.screens

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.ArrowBack
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.ScrollableTabRow
import androidx.compose.material3.Tab
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.RankingEntry
import com.bbs.lxlovo.top.ui.ErrorBox
import com.bbs.lxlovo.top.ui.LxlovoAvatar
import com.bbs.lxlovo.top.ui.VipBadge
import com.bbs.lxlovo.top.ui.vipNameColor

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun RankingScreen(
    api: ApiClient,
    onBack: () -> Unit,
    onUserClick: (Int) -> Unit,
    modifier: Modifier = Modifier,
) {
    var type by remember { mutableStateOf("checkin_today") }
    var items by remember { mutableStateOf<List<RankingEntry>>(emptyList()) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var retryKey by remember { mutableStateOf(0) }

    LaunchedEffect(type, retryKey) {
        loading = true
        error = null
        try {
            items = api.ranking(type)
        } catch (exception: Exception) {
            error = exception.message ?: "排行榜加载失败。"
        } finally {
            loading = false
        }
    }

    BackHandler(onBack = onBack)

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("排行榜") },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "返回")
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = MaterialTheme.colorScheme.surface.copy(alpha = 0.96f),
                ),
            )
        },
        modifier = modifier,
    ) { padding ->
        Column(Modifier.fillMaxSize().padding(padding)) {
            val types = listOf(
                "checkin_today" to "今日签到",
                "checkin" to "连续签到",
                "level" to "用户等级",
                "coins" to "金币",
                "relation" to "亲密度",
                "relation_level" to "亲密度等级",
            )
            ScrollableTabRow(
                selectedTabIndex = types.indexOfFirst { it.first == type }.coerceAtLeast(0),
                edgePadding = 12.dp,
                divider = {},
                modifier = Modifier.fillMaxWidth(),
            ) {
                types.forEach { (value, label) ->
                    Tab(selected = type == value, onClick = { type = value }, text = { Text(label) })
                }
            }
            when {
                loading -> Column(
                    Modifier.fillMaxSize(),
                    horizontalAlignment = Alignment.CenterHorizontally,
                    verticalArrangement = Arrangement.Center,
                ) { CircularProgressIndicator() }
                error != null -> ErrorBox(error!!) { retryKey++ }
                else -> LazyColumn(
                    modifier = Modifier.fillMaxSize(),
                    contentPadding = PaddingValues(start = 16.dp, end = 16.dp, top = 4.dp, bottom = 28.dp),
                    verticalArrangement = Arrangement.spacedBy(8.dp),
                ) {
                    items(items, key = { it.user.id }) { item ->
                        RankingRow(item, type) { onUserClick(item.user.id) }
                    }
                }
            }
        }
    }
}

@Composable
private fun RankingRow(item: RankingEntry, type: String, onClick: () -> Unit) {
    Surface(
        modifier = Modifier.fillMaxWidth().clickable(onClick = onClick),
        shape = androidx.compose.foundation.shape.RoundedCornerShape(18.dp),
        color = if (item.rank <= 3) {
            MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.55f)
        } else {
            MaterialTheme.colorScheme.surfaceContainerLow
        },
    ) {
        Row(
            modifier = Modifier.padding(horizontal = 14.dp, vertical = 11.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Text(
                item.rank.toString(),
                modifier = Modifier.width(24.dp),
                style = MaterialTheme.typography.titleSmall,
                fontWeight = FontWeight.Black,
                color = if (item.rank <= 3) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.outline,
            )
            LxlovoAvatar(item.user, 40)
            Spacer(Modifier.width(10.dp))
            Column(modifier = Modifier.weight(1f)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(
                        item.user.username,
                        style = MaterialTheme.typography.bodyMedium,
                        fontWeight = FontWeight.Bold,
                        color = vipNameColor(item.user) ?: MaterialTheme.colorScheme.onSurface,
                    )
                    if (item.user.vipActive) {
                        Spacer(Modifier.width(5.dp))
                        VipBadge(item.user)
                    }
                }
                Text(
                    "Lv.${item.user.level} · ${item.user.exp} EXP",
                    style = MaterialTheme.typography.labelSmall,
                    color = MaterialTheme.colorScheme.outline,
                )
            }
            Text(
                when (type) {
                    "coins" -> "${item.value} 金币"
                    "level" -> "Lv.${item.value}"
                    "checkin_today" -> item.checkedAt?.takeLast(8) ?: "今日已签到"
                    else -> "${item.value} 天"
                },
                style = MaterialTheme.typography.labelMedium,
                fontWeight = FontWeight.Bold,
                color = MaterialTheme.colorScheme.primary,
            )
        }
    }
}
