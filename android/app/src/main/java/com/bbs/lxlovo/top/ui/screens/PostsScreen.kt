package com.bbs.lxlovo.top.ui.screens

import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.expandVertically
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.shrinkVertically
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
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
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.itemsIndexed
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.ExpandLess
import androidx.compose.material.icons.outlined.Tune
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.FilledTonalButton
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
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
import android.media.MediaPlayer
import androidx.compose.ui.platform.LocalContext
import com.bbs.lxlovo.top.R
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.Board
import com.bbs.lxlovo.top.data.Post
import com.bbs.lxlovo.top.ui.BoardHeaderCard
import com.bbs.lxlovo.top.ui.EmptyBox
import com.bbs.lxlovo.top.ui.ErrorBox
import com.bbs.lxlovo.top.ui.PostCard
import com.bbs.lxlovo.top.ui.SkeletonList
import kotlinx.coroutines.launch

private val sortOptions = listOf(
    "random" to "随机",
    "latest" to "最新",
    "hot" to "热门",
    "featured" to "精华",
)

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PostsScreen(
    api: ApiClient,
    reloadKey: Int,
    initialBoardId: Int,
    onBoardChanged: (Int) -> Unit,
    onPostClick: (Int) -> Unit,
    onUserClick: (Int) -> Unit,
    modifier: Modifier = Modifier,
) {
    var boards by remember { mutableStateOf<List<Board>>(emptyList()) }
    var posts by remember { mutableStateOf<List<Post>>(emptyList()) }
    var boardId by remember { mutableIntStateOf(initialBoardId) }
    var sort by remember { mutableStateOf("random") }
    var page by remember { mutableIntStateOf(1) }
    var pages by remember { mutableIntStateOf(1) }
    var total by remember { mutableIntStateOf(0) }
    var loading by remember { mutableStateOf(true) }
    var loadingMore by remember { mutableStateOf(false) }
    var refreshing by remember { mutableStateOf(false) }
    var filtersOpen by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var retryKey by remember { mutableIntStateOf(0) }
    val scope = rememberCoroutineScope()
    val context = LocalContext.current

    val selectedBoard = boards.firstOrNull { it.id == boardId }
    val sortLabel = sortOptions.firstOrNull { it.first == sort }?.second ?: "最新"
    val summary = buildString {
        append(selectedBoard?.name ?: "全部分区")
        append(" · ")
        append(sortLabel)
        if (total > 0) {
            append(" · 共 ")
            append(total)
            append(" 篇")
        }
    }

    LaunchedEffect(Unit) {
        boards = runCatching { api.boards() }.getOrDefault(emptyList())
    }

    LaunchedEffect(initialBoardId) {
        if (initialBoardId != boardId) {
            boardId = initialBoardId
        }
    }

    LaunchedEffect(reloadKey, boardId, sort, retryKey) {
        loading = true
        error = null
        page = 1
        try {
            val result = api.posts(1, boardId.takeIf { it > 0 }, sort)
            posts = result.items
            pages = result.pages
            total = result.total
        } catch (exception: Exception) {
            error = exception.message ?: "文章加载失败。"
        } finally {
            loading = false
        }
    }

    fun refresh() {
        if (refreshing) return
        scope.launch {
            refreshing = true
            try {
                val result = api.posts(1, boardId.takeIf { it > 0 }, sort)
                posts = result.items
                pages = result.pages
                total = result.total
                page = 1
                error = null
            } catch (exception: Exception) {
                if (posts.isEmpty()) error = exception.message ?: "文章加载失败。"
            } finally {
                refreshing = false
                runCatching { MediaPlayer.create(context, R.raw.jiazai)?.start() }
            }
        }
    }

    fun loadMore() {
        if (loadingMore || page >= pages) return
        loadingMore = true
        scope.launch {
            try {
                val next = page + 1
                val result = api.posts(next, boardId.takeIf { it > 0 }, sort)
                posts = posts + result.items.filter { item -> posts.none { it.id == item.id } }
                page = next
                pages = result.pages
                total = result.total
            } catch (exception: Exception) {
                error = exception.message
            } finally {
                loadingMore = false
            }
        }
    }

    Column(modifier = modifier.fillMaxSize()) {
        // 压缩后的标题栏：只保留标题、当前筛选摘要与“筛选”按钮。
        Surface(
            modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 8.dp),
            shape = RoundedCornerShape(20.dp),
            color = MaterialTheme.colorScheme.primaryContainer,
            contentColor = MaterialTheme.colorScheme.onPrimaryContainer,
        ) {
            Row(
                modifier = Modifier.padding(start = 16.dp, end = 10.dp, top = 10.dp, bottom = 10.dp),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Column(modifier = Modifier.weight(1f)) {
                    Text(
                        "文章广场",
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.ExtraBold,
                    )
                    Text(
                        summary,
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.72f),
                        maxLines = 1,
                    )
                }
                FilledTonalButton(
                    onClick = { filtersOpen = !filtersOpen },
                    contentPadding = PaddingValues(horizontal = 12.dp, vertical = 6.dp),
                ) {
                    Icon(
                        if (filtersOpen) Icons.Outlined.ExpandLess else Icons.Outlined.Tune,
                        contentDescription = null,
                        modifier = Modifier.size(17.dp),
                    )
                    Spacer(Modifier.width(4.dp))
                    Text(if (filtersOpen) "收起" else "筛选", style = MaterialTheme.typography.labelMedium)
                }
            }
        }

        AnimatedVisibility(
            visible = filtersOpen,
            enter = fadeIn() + expandVertically(),
            exit = fadeOut() + shrinkVertically(),
        ) {
            Surface(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(start = 16.dp, end = 16.dp, bottom = 8.dp),
                shape = RoundedCornerShape(22.dp),
                color = MaterialTheme.colorScheme.surfaceContainerLow,
            ) {
                Column {
                    Text(
                        "板块分类",
                        modifier = Modifier.padding(start = 16.dp, top = 12.dp),
                        style = MaterialTheme.typography.labelMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                    LazyRow(
                        modifier = Modifier.fillMaxWidth(),
                        contentPadding = PaddingValues(horizontal = 12.dp, vertical = 6.dp),
                        horizontalArrangement = Arrangement.spacedBy(7.dp),
                    ) {
                        item {
                            FilterChip(
                                selected = boardId == 0,
                                onClick = {
                                    boardId = 0
                                    onBoardChanged(0)
                                    filtersOpen = false
                                },
                                label = { Text("全部") },
                            )
                        }
                        items(boards, key = { it.id }) { board ->
                            FilterChip(
                                selected = boardId == board.id,
                                onClick = {
                                    boardId = board.id
                                    onBoardChanged(board.id)
                                    filtersOpen = false
                                },
                                label = { Text(board.name) },
                            )
                        }
                    }
                    Text(
                        "排序方式",
                        modifier = Modifier.padding(start = 16.dp),
                        style = MaterialTheme.typography.labelMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                    Row(
                        modifier = Modifier.fillMaxWidth().padding(horizontal = 12.dp, vertical = 6.dp),
                        horizontalArrangement = Arrangement.spacedBy(6.dp),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        sortOptions.forEach { (value, label) ->
                            FilterChip(
                                selected = sort == value,
                                onClick = {
                                    sort = value
                                    filtersOpen = false
                                },
                                label = { Text(label) },
                            )
                        }
                    }
                }
            }
        }

        PullToRefreshBox(
            isRefreshing = refreshing,
            onRefresh = ::refresh,
            modifier = Modifier.fillMaxSize(),
        ) {
            when {
                loading && posts.isEmpty() -> SkeletonList(Modifier.fillMaxSize())
                error != null && posts.isEmpty() -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                    ErrorBox(error!!) { retryKey++ }
                }
                posts.isEmpty() -> EmptyBox("这个板块还没有文章。", Modifier.fillMaxSize())
                else -> LazyColumn(
                    modifier = Modifier.fillMaxSize(),
                    contentPadding = PaddingValues(start = 16.dp, end = 16.dp, top = 4.dp, bottom = 24.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp),
                ) {
                    if (selectedBoard != null) {
                        item(key = "board-header-${selectedBoard.id}") {
                            BoardHeaderCard(selectedBoard, onUserClick)
                        }
                    }
                    itemsIndexed(posts, key = { _, post -> post.id }) { index, post ->
                        com.bbs.lxlovo.top.ui.RevealOnLoad(index) {
                            PostCard(post, { onPostClick(post.id) }, onUserClick)
                        }
                    }
                    item {
                        if (page < pages) {
                            Box(Modifier.fillMaxWidth().padding(8.dp), contentAlignment = Alignment.Center) {
                                if (loadingMore) {
                                    CircularProgressIndicator(Modifier.size(22.dp), strokeWidth = 2.dp)
                                } else {
                                    TextButton(onClick = ::loadMore) { Text("加载更多") }
                                }
                            }
                        } else {
                            Text(
                                "已经到底了",
                                modifier = Modifier.fillMaxWidth().padding(16.dp),
                                style = MaterialTheme.typography.labelSmall,
                                color = MaterialTheme.colorScheme.outline,
                                textAlign = androidx.compose.ui.text.style.TextAlign.Center,
                            )
                        }
                    }
                }
            }
        }
    }
}
