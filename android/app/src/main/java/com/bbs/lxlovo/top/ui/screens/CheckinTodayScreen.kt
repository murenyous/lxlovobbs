package com.bbs.lxlovo.top.ui.screens

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.itemsIndexed
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.ArrowBack
import androidx.compose.material3.Button
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.runtime.rememberCoroutineScope
import kotlinx.coroutines.launch
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.RankingEntry
import com.bbs.lxlovo.top.data.User

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun CheckinTodayScreen(
    api: ApiClient,
    currentUser: User?,
    onBack: () -> Unit,
    onUserUpdated: (User) -> Unit,
) {
    var items by remember { mutableStateOf<List<RankingEntry>>(emptyList()) }
    var loading by remember { mutableStateOf(true) }
    var signing by remember { mutableStateOf(false) }
    var message by remember { mutableStateOf<String?>(null) }
    val scope = rememberCoroutineScope()

    suspend fun reload() {
        loading = true
        runCatching { api.ranking("checkin_today") }.onSuccess { items = it }
        loading = false
    }
    LaunchedEffect(Unit) { reload() }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("今日签到") },
                navigationIcon = {
                    IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "返回") }
                },
            )
        },
    ) { padding ->
        Column(Modifier.fillMaxSize().padding(padding)) {
            Surface(
                shape = RoundedCornerShape(22.dp),
                color = MaterialTheme.colorScheme.primaryContainer,
                modifier = Modifier.fillMaxWidth().padding(16.dp),
            ) {
                Column(Modifier.padding(16.dp)) {
                    Text("每日签到", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                    Text("今日前 10 名签到获得双倍奖励", style = MaterialTheme.typography.bodySmall)
                    androidx.compose.foundation.layout.Spacer(Modifier.padding(4.dp))
                    Button(
                        onClick = {
                            signing = true
                            scope.launch {
                                runCatching { api.checkin() }
                                    .onSuccess { onUserUpdated(it.user); message = it.message; reload() }
                                    .onFailure { message = it.message }
                                signing = false
                            }
                        },
                        enabled = currentUser != null && !signing,
                        modifier = Modifier.fillMaxWidth(),
                    ) { Text(if (signing) "签到中…" else "立即签到") }
                    message?.let { Text(it, style = MaterialTheme.typography.labelSmall) }
                }
            }
            if (loading) {
                Text("加载中…", modifier = Modifier.padding(16.dp))
            } else {
                LazyColumn(
                    contentPadding = PaddingValues(horizontal = 16.dp, vertical = 4.dp),
                    verticalArrangement = Arrangement.spacedBy(8.dp),
                ) {
                    itemsIndexed(items) { index, entry ->
                        Surface(
                            shape = RoundedCornerShape(18.dp),
                            color = MaterialTheme.colorScheme.surfaceContainerLow,
                            modifier = Modifier.fillMaxWidth(),
                        ) {
                            Row(Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                                Text(
                                    "${index + 1}",
                                    modifier = Modifier.padding(end = 12.dp),
                                    fontWeight = FontWeight.Black,
                                    color = if (index < 3) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.outline,
                                )
                                com.bbs.lxlovo.top.ui.LxlovoAvatar(entry.user, 38)
                                Column(Modifier.weight(1f).padding(start = 10.dp)) {
                                    Text(entry.user.username, fontWeight = FontWeight.SemiBold)
                                    Text(
                                        entry.checkedAt?.takeLast(8).orEmpty(),
                                        style = MaterialTheme.typography.labelSmall,
                                        color = MaterialTheme.colorScheme.outline,
                                    )
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}
