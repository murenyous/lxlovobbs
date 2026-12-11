package com.bbs.lxlovo.top.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.foundation.lazy.itemsIndexed
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.ArrowBack
import androidx.compose.material.icons.outlined.Casino
import androidx.compose.material.icons.outlined.Leaderboard
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.util.playClick
import com.bbs.lxlovo.top.data.GameRank
import com.bbs.lxlovo.top.data.GameResult
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun GameScreen(api: ApiClient, onBack: () -> Unit) {
    var page by remember { mutableStateOf("list") }
    var boardType by remember { mutableStateOf("earn") }
    var ranks by remember { mutableStateOf<List<GameRank>>(emptyList()) }
    var bet by remember { mutableStateOf(20) }
    var custom by remember { mutableStateOf("") }
    var roll by remember { mutableStateOf(1) }
    var rolling by remember { mutableStateOf(false) }
    var result by remember { mutableStateOf<GameResult?>(null) }
    var message by remember { mutableStateOf<String?>(null) }
    var coins by remember { mutableStateOf(0) }
    var history by remember { mutableStateOf<List<com.bbs.lxlovo.top.data.GameHistoryItem>>(emptyList()) }
    val context = androidx.compose.ui.platform.LocalContext.current
    val scope = rememberCoroutineScope()
    LaunchedEffect(Unit) { runCatching { api.gameHistory() }.onSuccess { (c, h) -> coins = c; history = h } }

    fun loadBoard(type: String) {
        boardType = type
        page = "board"
        scope.launch { runCatching { api.gameLeaderboard(type) }.onSuccess { ranks = it }.onFailure { message = it.message } }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text(when (page) { "guess" -> "猜大小"; "board" -> "游戏排行榜"; else -> "游戏中心" }) },
                navigationIcon = {
                    IconButton(onClick = {
                        if (page == "list") onBack() else page = "list"
                    }) { Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "返回") }
                },
                actions = { if (page == "list") TextButton(onClick = { loadBoard("earn") }) { Text("排行榜") } },
            )
        },
    ) { padding ->
        Column(Modifier.fillMaxSize().padding(padding)) {
            when (page) {
                "list" -> LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
                    item {
                        Card(shape = RoundedCornerShape(24.dp)) {
                            Column(Modifier.padding(18.dp)) {
                                Text("猜大小", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Black)
                                Text("1-3 小，4-6 大。猜中获得投入金币，猜错扣除。")
                                Spacer(Modifier.height(10.dp))
                                Button(onClick = { playClick(context); page = "guess" }) { Icon(Icons.Outlined.Casino, null); Spacer(Modifier.width(6.dp)); Text("进入游戏") }
                            }
                        }
                    }
                    item {
                        Card(shape = RoundedCornerShape(24.dp)) {
                            Column(Modifier.padding(18.dp)) {
                                Text("锻造大金币", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Black)
                                Text("100 金币开始，每次锻造 20 金币，成功增加 20 金币价值。")
                                Spacer(Modifier.height(10.dp))
                                Button(onClick = { playClick(context); page = "forge" }) {
                                    Icon(Icons.Outlined.Casino, null)
                                    Spacer(Modifier.width(6.dp))
                                    Text("进入锻造")
                                }
                            }
                        }
                    }
                    item { OutlinedButton(onClick = { loadBoard("earn") }, modifier = Modifier.fillMaxWidth()) { Text("查看排行榜与评论") } }
                }
                "board" -> {
                    val tabs = listOf("earn" to "赚取榜", "loss" to "亏损榜")
                    ScrollableTabRow(selectedTabIndex = tabs.indexOfFirst { it.first == boardType }.coerceAtLeast(0), edgePadding = 8.dp) {
                        tabs.forEach { (value, label) -> Tab(selected = boardType == value, onClick = { loadBoard(value) }, text = { Text(label) }) }
                    }
                    LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        itemsIndexed(ranks) { index, rank ->
                            Surface(shape = RoundedCornerShape(18.dp), color = MaterialTheme.colorScheme.surfaceContainerLow, modifier = Modifier.fillMaxWidth()) {
                                Row(Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                                    Text("${index + 1}", modifier = Modifier.width(32.dp), fontWeight = FontWeight.Black)
                                    com.bbs.lxlovo.top.ui.LxlovoAvatar(com.bbs.lxlovo.top.data.User(username = rank.username, avatarUrl = rank.avatarUrl), 36)
                                    Text(rank.username, modifier = Modifier.weight(1f).padding(start = 10.dp), fontWeight = FontWeight.SemiBold)
                                    Text("${rank.value} 金币", color = if (rank.value >= 0) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.error)
                                }
                            }
                        }
                        item { OutlinedButton(onClick = { page = "list" }, modifier = Modifier.fillMaxWidth()) { Text("返回游戏列表") } }
                    }
                }
                "forge" -> ForgeGameScreen(api, onBack = { page = "list" })
                "guess" -> Column(
                    Modifier.fillMaxSize().padding(20.dp).verticalScroll(rememberScrollState()),
                    horizontalAlignment = Alignment.CenterHorizontally,
                ) {
                    Text("当前金币：$coins", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                    Spacer(Modifier.height(8.dp))
                    Text("$roll", style = MaterialTheme.typography.displayLarge, fontWeight = FontWeight.Black, color = MaterialTheme.colorScheme.primary)
                    Text("1-3 小 · 4-6 大", style = MaterialTheme.typography.bodyMedium)
                    Spacer(Modifier.height(16.dp))
                    Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                        listOf(1, 2, 3, 5, 10, 20, 50, 100, 500, 1000).forEach { value ->
                            FilterChip(selected = bet == value, onClick = { bet = value }, label = { Text("$value") })
                        }
                    }
                    Spacer(Modifier.height(8.dp))
                    OutlinedTextField(custom, { custom = it.filter { c -> c.isDigit() }.take(8); if (custom.isNotBlank()) bet = custom.toIntOrNull() ?: bet }, label = { Text("自定义金币") }, singleLine = true)
                    Spacer(Modifier.height(12.dp))
                    Row(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                        Button(onClick = {
                            if (rolling) return@Button
                            playClick(context)
                            rolling = true; result = null
                            scope.launch {
                                repeat(12) { roll = (1..6).random(); delay(60) }
                                runCatching { api.playGuess(bet, "big") }.onSuccess { result = it; roll = it.roll }.onFailure { message = it.message }
                                rolling = false
                            }
                        }, enabled = !rolling, modifier = Modifier.weight(1f)) { Text("大") }
                        Button(onClick = {
                            if (rolling) return@Button
                            playClick(context)
                            rolling = true; result = null
                            scope.launch {
                                repeat(12) { roll = (1..6).random(); delay(60) }
                                runCatching { api.playGuess(bet, "small") }.onSuccess { result = it; roll = it.roll }.onFailure { message = it.message }
                                rolling = false
                            }
                        }, enabled = !rolling, modifier = Modifier.weight(1f)) { Text("小") }
                    }
                    Spacer(Modifier.height(12.dp))
                    result?.let { Text(it.message, color = if (it.win) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.error) }
                    message?.let { Text(it, color = MaterialTheme.colorScheme.error) }
                    Spacer(Modifier.height(20.dp))
                    Text("操作记录", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                    if (history.isEmpty()) Text("暂无记录", style = MaterialTheme.typography.bodySmall)
                    history.take(20).forEach { record ->
                        val choiceText = when (record.choice) { "big" -> "大"; "small" -> "小"; "cashout" -> "取出"; else -> record.choice }
                        Text(
                            "投入 ${record.bet} 金币，选择 $choiceText，${if (record.win) "赢得" else "损失"} ${kotlin.math.abs(record.profit)} 金币",
                            style = MaterialTheme.typography.bodySmall,
                            color = if (record.profit >= 0) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.error,
                        )
                    }
                }
            }
        }
    }
}
