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
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.ArrowBack
import androidx.compose.material.icons.outlined.Article
import androidx.compose.material.icons.outlined.ChevronRight
import androidx.compose.material.icons.outlined.Clear
import androidx.compose.material.icons.outlined.Forum
import androidx.compose.material.icons.outlined.History
import androidx.compose.material.icons.outlined.Person
import androidx.compose.material.icons.outlined.Search
import androidx.compose.material.icons.outlined.TrendingUp
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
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
import androidx.compose.ui.focus.FocusRequester
import androidx.compose.ui.focus.focusRequester
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.AppPrefs
import com.bbs.lxlovo.top.data.Board
import com.bbs.lxlovo.top.data.SearchResult
import com.bbs.lxlovo.top.data.User
import com.bbs.lxlovo.top.ui.EmptyBox
import com.bbs.lxlovo.top.ui.ErrorBox
import com.bbs.lxlovo.top.ui.LxlovoAvatar
import com.bbs.lxlovo.top.ui.PostCard
import com.bbs.lxlovo.top.ui.SectionHeader
import com.bbs.lxlovo.top.ui.formatCount
import com.bbs.lxlovo.top.ui.parseColor
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun SearchScreen(
    api: ApiClient,
    initialQuery: String,
    onBack: () -> Unit,
    onPostClick: (Int) -> Unit,
    onUserClick: (Int) -> Unit,
    onBoardClick: (Int) -> Unit,
) {
    val context = LocalContext.current
    val prefs = remember { AppPrefs(context) }
    val scope = rememberCoroutineScope()
    val focusRequester = remember { FocusRequester() }
    var query by remember { mutableStateOf(initialQuery) }
    var result by remember { mutableStateOf<SearchResult?>(null) }
    var loading by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var filter by remember { mutableStateOf("all") }
    var recent by remember { mutableStateOf(prefs.recentSearches) }
    var online by remember { mutableStateOf<List<User>>(emptyList()) }

    fun search(keyword: String = query) {
        val text = keyword.trim()
        if (text.isBlank() || loading) return
        query = text
        loading = true
        error = null
        filter = "all"
        scope.launch {
            try {
                result = api.search(text)
                prefs.addRecentSearch(text)
                recent = prefs.recentSearches
            } catch (exception: Exception) {
                error = exception.message ?: "搜索失败。"
            } finally {
                loading = false
            }
        }
    }

    LaunchedEffect(Unit) {
        delay(160)
        focusRequester.requestFocus()
        if (initialQuery.isNotBlank()) search(initialQuery)
        runCatching { online = api.onlineUsers() }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Column {
                        Text("搜索社区", fontWeight = FontWeight.Bold)
                        Text(
                            "帖子、用户与板块",
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }
                },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.Outlined.ArrowBack, contentDescription = "返回")
                    }
                },
            )
        },
    ) { padding ->
        Column(modifier = Modifier.fillMaxSize().padding(padding)) {
            Surface(
                modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 8.dp),
                shape = RoundedCornerShape(28.dp),
                color = MaterialTheme.colorScheme.surfaceContainerHigh,
            ) {
                OutlinedTextField(
                    value = query,
                    onValueChange = { query = it.take(80) },
                    modifier = Modifier.fillMaxWidth().focusRequester(focusRequester),
                    placeholder = { Text("搜索帖子、用户或板块") },
                    singleLine = true,
                    shape = RoundedCornerShape(28.dp),
                    leadingIcon = { Icon(Icons.Outlined.Search, contentDescription = null) },
                    trailingIcon = {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            if (query.isNotEmpty()) {
                                IconButton(onClick = { query = "" }) {
                                    Icon(Icons.Outlined.Clear, contentDescription = "清空")
                                }
                            }
                            if (loading) {
                                CircularProgressIndicator(Modifier.size(20.dp), strokeWidth = 2.dp)
                            } else {
                                IconButton(onClick = { search() }) {
                                    Icon(Icons.Outlined.Search, contentDescription = "搜索")
                                }
                            }
                        }
                    },
                    keyboardOptions = KeyboardOptions(imeAction = ImeAction.Search),
                    keyboardActions = KeyboardActions(onSearch = { search() }),
                )
            }

            when {
                error != null -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                    ErrorBox(error!!) { search() }
                }
                result == null -> SearchDiscovery(
                    recent = recent,
                    onSearch = { search(it) },
                    onClearRecent = {
                        prefs.clearRecentSearches()
                        recent = emptyList()
                    },
                )
                result!!.posts.isEmpty() && result!!.users.isEmpty() && result!!.boards.isEmpty() ->
                    EmptyBox("没有找到「${query}」的相关内容", Modifier.fillMaxSize())
                else -> SearchResults(
                    data = result!!,
                    filter = filter,
                    onFilterChange = { filter = it },
                    onPostClick = onPostClick,
                    onUserClick = onUserClick,
                    onBoardClick = onBoardClick,
                    online = online,
                )
            }
        }
    }
}

@Composable
private fun SearchDiscovery(
    recent: List<String>,
    onSearch: (String) -> Unit,
    onClearRecent: () -> Unit,
) {
    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(start = 16.dp, end = 16.dp, top = 8.dp, bottom = 24.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp),
    ) {
        item {
            Surface(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(26.dp),
                color = MaterialTheme.colorScheme.primaryContainer,
                contentColor = MaterialTheme.colorScheme.onPrimaryContainer,
            ) {
                Column(modifier = Modifier.padding(22.dp)) {
                    Icon(Icons.Outlined.Search, contentDescription = null, modifier = Modifier.size(32.dp))
                    Spacer(Modifier.height(12.dp))
                    Text("发现社区里的内容", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.ExtraBold)
                    Spacer(Modifier.height(4.dp))
                    Text(
                        "输入关键词，搜索文章、成员或感兴趣的板块。",
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.72f),
                    )
                }
            }
        }
        if (recent.isNotEmpty()) {
            item {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Outlined.History, contentDescription = null, modifier = Modifier.size(17.dp))
                    Spacer(Modifier.width(6.dp))
                    Text("最近搜索", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                    Spacer(Modifier.weight(1f))
                    TextButton(onClick = onClearRecent) { Text("清空") }
                }
            }
            item {
                LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    items(recent) { keyword ->
                        FilterChip(
                            selected = false,
                            onClick = { onSearch(keyword) },
                            label = { Text(keyword, maxLines = 1, overflow = TextOverflow.Ellipsis) },
                        )
                    }
                }
            }
        }
        item {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Icon(Icons.Outlined.TrendingUp, contentDescription = null, modifier = Modifier.size(17.dp))
                Spacer(Modifier.width(6.dp))
                Text("热门搜索", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
            }
        }
        item {
            LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                items(listOf("技术", "生活", "公告", "教程", "闲聊")) { keyword ->
                    FilterChip(
                        selected = false,
                        onClick = { onSearch(keyword) },
                        label = { Text(keyword) },
                    )
                }
            }
        }
        item {
            Card(
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceContainerLow),
                shape = RoundedCornerShape(22.dp),
            ) {
                Column(modifier = Modifier.padding(18.dp)) {
                    Text("搜索小技巧", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                    Spacer(Modifier.height(6.dp))
                    Text(
                        "输入作者名可以找到他发布的内容；输入板块名可以直接进入板块。",
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                }
            }
        }
    }
}

@Composable
private fun SearchResults(
    data: SearchResult,
    filter: String,
    onFilterChange: (String) -> Unit,
    onPostClick: (Int) -> Unit,
    onUserClick: (Int) -> Unit,
    onBoardClick: (Int) -> Unit,
    online: List<User> = emptyList(),
) {
    val total = data.posts.size + data.users.size + data.boards.size
    Column(modifier = Modifier.fillMaxSize()) {
        Row(
            modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Text(
                "找到 $total 个结果",
                style = MaterialTheme.typography.labelMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.weight(1f),
            )
        }
        LazyRow(
            modifier = Modifier.fillMaxWidth(),
            contentPadding = PaddingValues(horizontal = 16.dp, vertical = 8.dp),
            horizontalArrangement = Arrangement.spacedBy(8.dp),
        ) {
            items(
                listOf(
                    "all" to "全部",
                    "posts" to "帖子 ${data.posts.size}",
                    "users" to "用户 ${data.users.size}",
                    "boards" to "板块 ${data.boards.size}",
                )
            ) { (value, label) ->
                FilterChip(
                    selected = filter == value,
                    onClick = { onFilterChange(value) },
                    label = { Text(label) },
                )
            }
        }

        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            contentPadding = PaddingValues(start = 16.dp, end = 16.dp, top = 2.dp, bottom = 24.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            if ((filter == "all" || filter == "users") && data.users.isNotEmpty()) {
                item { SectionHeader("用户") }
                items(data.users, key = { "user-${it.id}" }) { user ->
                    SearchUserCard(user, onUserClick)
                }
            }
            if ((filter == "all" || filter == "boards") && data.boards.isNotEmpty()) {
                item { SectionHeader("板块") }
                item {
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        items(data.boards, key = { it.id }) { board ->
                            SearchBoardCard(board, onBoardClick)
                        }
                    }
                }
            }
            if ((filter == "all" || filter == "posts") && data.posts.isNotEmpty()) {
                item { SectionHeader("帖子") }
                items(data.posts, key = { "post-${it.id}" }) { post ->
                    PostCard(post, { onPostClick(post.id) }, onUserClick)
                }
            }
            if (online.isNotEmpty()) {
                item { SectionHeader("在线用户") }
                item {
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                        items(online, key = { "online-${it.id}" }) { user ->
                            Column(
                                modifier = Modifier.width(64.dp).clickable { onUserClick(user.id) },
                                horizontalAlignment = Alignment.CenterHorizontally,
                            ) {
                                LxlovoAvatar(user, 44)
                                Text(user.username, maxLines = 1, overflow = TextOverflow.Ellipsis, style = MaterialTheme.typography.labelSmall)
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun SearchUserCard(user: User, onClick: (Int) -> Unit) {
    Surface(
        modifier = Modifier.fillMaxWidth().clickable { onClick(user.id) },
        shape = RoundedCornerShape(20.dp),
        color = MaterialTheme.colorScheme.surfaceContainerLow,
    ) {
        Row(
            modifier = Modifier.padding(horizontal = 14.dp, vertical = 12.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            LxlovoAvatar(user, 46)
            Spacer(Modifier.width(12.dp))
            Column(modifier = Modifier.weight(1f)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(user.username, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                    Spacer(Modifier.width(7.dp))
                    Text(
                        "Lv.${user.level}",
                        style = MaterialTheme.typography.labelSmall,
                        color = parseColor(user.levelColor),
                    )
                }
                Text(
                    user.bio.ifBlank { user.levelName },
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                )
            }
            Icon(Icons.Outlined.ChevronRight, contentDescription = null, tint = MaterialTheme.colorScheme.outline)
        }
    }
}

@Composable
private fun SearchBoardCard(board: Board, onClick: (Int) -> Unit) {
    val tone = parseColor(board.color)
    Surface(
        modifier = Modifier.width(160.dp).clickable { onClick(board.id) },
        shape = RoundedCornerShape(22.dp),
        color = tone.copy(alpha = 0.12f),
        contentColor = tone,
    ) {
        Column(modifier = Modifier.padding(15.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Surface(shape = RoundedCornerShape(12.dp), color = tone.copy(alpha = 0.18f)) {
                    Box(modifier = Modifier.size(34.dp), contentAlignment = Alignment.Center) {
                        Icon(Icons.Outlined.Forum, contentDescription = null, modifier = Modifier.size(18.dp), tint = tone)
                    }
                }
                Spacer(Modifier.width(8.dp))
                Text(board.name, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, maxLines = 1)
            }
            Spacer(Modifier.height(8.dp))
            Text(
                "${formatCount(board.postCount)} 篇文章",
                style = MaterialTheme.typography.labelSmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
        }
    }
}
