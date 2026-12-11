package com.bbs.lxlovo.top.ui.screens

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.ArrowBack
import androidx.compose.material.icons.outlined.Download
import androidx.compose.material.icons.outlined.Star
import androidx.compose.material.icons.outlined.MoreVert
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import coil.compose.AsyncImage
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.StoreApp
import com.bbs.lxlovo.top.data.StoreDetail
import com.bbs.lxlovo.top.util.openUrl
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun StoreScreen(api: ApiClient, onUserClick: (Int) -> Unit, startMine: Boolean = false) {
    var sort by remember { mutableStateOf("downloads") }
    var apps by remember { mutableStateOf<List<StoreApp>>(emptyList()) }
    var detail by remember { mutableStateOf<StoreDetail?>(null) }
    var loading by remember { mutableStateOf(true) }
    var publishing by remember { mutableStateOf(false) }
    var showDownloads by remember { mutableStateOf(false) }
    var showMine by remember { mutableStateOf(startMine) }
    var mineDetail by remember { mutableStateOf<StoreDetail?>(null) }
    val context = LocalContext.current
    val scope = rememberCoroutineScope()

    LaunchedEffect(sort) {
        loading = true
        runCatching { api.storeApps(sort) }.onSuccess { apps = it }
        loading = false
    }

    if (showDownloads) {
        DownloadsScreen(context, onBack = { showDownloads = false })
        return
    }

    if (publishing) {
        PublishAppScreen(api, onBack = { publishing = false }, onPublished = { publishing = false; sort = "downloads" })
        return
    }

    if (showMine) {
        MyAppsScreen(api, onBack = { showMine = false }, onOpen = { id -> scope.launch { runCatching { api.storeApp(id) }.onSuccess { detail = it; showMine = false } } })
        return
    }

    detail?.let { d ->
        StoreDetailScreen(api, d, context, onBack = { detail = null }, onUserClick = onUserClick)
        return
    }

    Column(Modifier.fillMaxSize().clickable(
        interactionSource = remember { androidx.compose.foundation.interaction.MutableInteractionSource() },
        indication = null,
    ) {}) {
        Row(Modifier.fillMaxWidth().padding(horizontal = 12.dp, vertical = 6.dp), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            Button(onClick = { publishing = true }, modifier = Modifier.weight(1f)) { Text("发布应用") }
            OutlinedButton(onClick = { showDownloads = true }, modifier = Modifier.weight(1f)) { Text("下载管理") }
            OutlinedButton(onClick = { showMine = true }, modifier = Modifier.weight(1f)) { Text("我的应用") }
        }
        LazyRow(contentPadding = PaddingValues(12.dp), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            items(listOf("downloads" to "下载榜", "rating" to "评分榜", "featured" to "星标应用", "random" to "随机推荐")) { (value, label) ->
                FilterChip(selected = sort == value, onClick = { sort = value }, label = { Text(label) })
            }
        }
        if (loading) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator() }
        } else {
            LazyColumn(contentPadding = PaddingValues(12.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(apps, key = { it.id }) { app ->
                    ElevatedCard(modifier = Modifier.fillMaxWidth().clickable {
                        scope.launch { runCatching { api.storeApp(app.id) }.onSuccess { detail = it } }
                    }) {
                        Row(Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                            AsyncImage(model = app.icon, contentDescription = app.name, modifier = Modifier.size(52.dp))
                            Column(Modifier.weight(1f).padding(horizontal = 10.dp)) {
                                Text(app.name, fontWeight = FontWeight.Bold)
                                if (app.featured) AssistChip(onClick = {}, label = { Text("官方推荐") })
                                Text(app.summary, maxLines = 2, style = MaterialTheme.typography.bodySmall)
                                Text("★ ${app.rating} · ${app.downloads} 次下载 · ${app.size}", style = MaterialTheme.typography.labelSmall)
                            }
                            IconButton(onClick = {
                                scope.launch {
                                    runCatching {
                                        val (url, _) = api.storeDownload(app.id)
                                        enqueueApk(context, url, app.name)
                                    }
                                }
                            }) { Icon(Icons.Outlined.Download, contentDescription = "下载") }
                        }
                    }
                }
            }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun StoreDetailScreen(api: ApiClient, detail: StoreDetail, context: android.content.Context, onBack: () -> Unit, onUserClick: (Int) -> Unit) {
    var tab by remember { mutableStateOf(0) }
    var reviewText by remember { mutableStateOf("") }
    var rating by remember { mutableStateOf(5) }
    var fav by remember { mutableStateOf(detail.favorited) }
    var menuOpen by remember { mutableStateOf(false) }
    var reportOpen by remember { mutableStateOf(false) }
    var reportReason by remember { mutableStateOf("") }
    var editOpen by remember { mutableStateOf(false) }
    val app = detail.app
    val scope = rememberCoroutineScope()
    Column(Modifier.fillMaxSize()) {
        TopAppBar(
            title = { Text(app.name) },
            navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "返回") } },
            actions = {
                IconButton(onClick = { scope.launch { runCatching { fav = api.storeFavorite(app.id) } } }) {
                    Icon(Icons.Outlined.Star, contentDescription = "收藏", tint = if (fav) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Box {
                    IconButton(onClick = { menuOpen = true }) { Icon(Icons.Outlined.MoreVert, contentDescription = "更多") }
                    DropdownMenu(expanded = menuOpen, onDismissRequest = { menuOpen = false }) {
                        DropdownMenuItem(text = { Text("举报应用") }, onClick = { menuOpen = false; reportOpen = true })
                        if (detail.canManage) {
                            DropdownMenuItem(text = { Text("编辑软件") }, onClick = { menuOpen = false; editOpen = true })
                            DropdownMenuItem(text = { Text("下架应用") }, onClick = {
                                menuOpen = false
                                scope.launch { runCatching { api.storeRemove(app.id) }.onSuccess { onBack() } }
                            })
                        }
                    }
                }
            },
        )
        TabRow(selectedTabIndex = tab) {
            Tab(selected = tab == 0, onClick = { tab = 0 }, text = { Text("详情") })
            Tab(selected = tab == 1, onClick = { tab = 1 }, text = { Text("评论") })
            Tab(selected = tab == 2, onClick = { tab = 2 }, text = { Text("版本") })
        }
        when (tab) {
            0 -> LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                item { Row(verticalAlignment = Alignment.CenterVertically) { AsyncImage(app.icon, null, Modifier.size(72.dp)); Column(Modifier.padding(start = 12.dp)) { Text(app.name, style = MaterialTheme.typography.headlineSmall); Text("★ ${app.rating} · ${app.downloads} 次下载 · ${app.size}") } } }
                item { Text(app.summary, style = MaterialTheme.typography.titleMedium) }
                if (detail.screenshots.isNotEmpty()) item {
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        items(detail.screenshots) { shot -> AsyncImage(model = shot, contentDescription = "截图", modifier = Modifier.height(180.dp)) }
                    }
                }
                item { Text(detail.description, style = MaterialTheme.typography.bodyMedium) }
                item { Text("发布者：${app.authorName}", modifier = Modifier.clickable { onUserClick(app.authorId) }, color = MaterialTheme.colorScheme.primary) }
            }
            1 -> LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                item {
                    Card {
                        Column(Modifier.padding(12.dp)) {
                            Row { repeat(5) { i -> IconButton(onClick = { rating = i + 1 }) { Icon(Icons.Outlined.Star, null, tint = if (i < rating) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.outline) } } }
                            OutlinedTextField(reviewText, { reviewText = it }, label = { Text("评论内容") }, modifier = Modifier.fillMaxWidth())
                            Button(onClick = { scope.launch { runCatching { api.storeReview(app.id, rating, reviewText) }.onSuccess { reviewText = "" } } }) { Text("发布评论") }
                        }
                    }
                }
                items(detail.reviews) { r -> Card { Column(Modifier.padding(12.dp)) { Text("${r.username}  ${"★".repeat(r.rating)}"); Text(r.content) } } }
            }
            else -> LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(detail.versions) { v -> Card { Column(Modifier.padding(12.dp)) { Text("${v.channel} ${v.version}", fontWeight = FontWeight.Bold); Text(v.size); Text(v.changelog); Button(onClick = { scope.launch { runCatching { api.storeDownload(app.id) }.onSuccess { (u, _) -> enqueueApk(context, u, app.name) } } }) { Text("下载") } } } }
            }
        }
    }
    if (reportOpen) {
        AlertDialog(onDismissRequest = { reportOpen = false }, title = { Text("举报应用") },
            text = { OutlinedTextField(reportReason, { reportReason = it }, label = { Text("举报原因") }) },
            confirmButton = { Button(onClick = { scope.launch { runCatching { api.storeReport(app.id, reportReason) }.onSuccess { reportOpen = false; reportReason = "" } } }) { Text("提交") } },
            dismissButton = { TextButton(onClick = { reportOpen = false }) { Text("取消") } })
    }
    if (editOpen) {
        EditAppDialog(api, detail, onClose = { editOpen = false }, onSaved = { editOpen = false; onBack() })
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun MyAppsScreen(api: ApiClient, onBack: () -> Unit, onOpen: (Int) -> Unit) {
    var apps by remember { mutableStateOf<List<StoreApp>>(emptyList()) }
    LaunchedEffect(Unit) { runCatching { api.storeMyApps() }.onSuccess { apps = it } }
    Column(Modifier.fillMaxSize()) {
        TopAppBar(title = { Text("我的应用") }, navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Outlined.ArrowBack, null) } })
        LazyColumn(contentPadding = PaddingValues(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            items(apps, key = { it.id }) { app -> Card(Modifier.fillMaxWidth().clickable { onOpen(app.id) }) { Row(Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) { AsyncImage(app.icon, null, Modifier.size(44.dp)); Column(Modifier.padding(start = 10.dp)) { Text(app.name, fontWeight = FontWeight.Bold); Text("${app.downloads} 次下载") } } } }
        }
    }
}

@Composable
private fun EditAppDialog(api: ApiClient, detail: StoreDetail, onClose: () -> Unit, onSaved: () -> Unit) {
    var name by remember { mutableStateOf(detail.app.name) }
    var summary by remember { mutableStateOf(detail.app.summary) }
    var description by remember { mutableStateOf(detail.description) }
    var icon by remember { mutableStateOf(detail.app.icon) }
    var shots by remember { mutableStateOf(detail.screenshots.joinToString(",")) }
    val scope = rememberCoroutineScope()
    AlertDialog(onDismissRequest = onClose, title = { Text("编辑软件") }, text = {
        Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
            OutlinedTextField(name, { name = it }, label = { Text("名称") }); OutlinedTextField(summary, { summary = it }, label = { Text("简介") }); OutlinedTextField(description, { description = it }, label = { Text("介绍") }, minLines = 3); OutlinedTextField(icon, { icon = it }, label = { Text("图标") }); OutlinedTextField(shots, { shots = it }, label = { Text("截图（逗号分隔）") })
        }
    }, confirmButton = { Button(onClick = { scope.launch { runCatching { api.storeUpdate(detail.app.id, name, summary, description, icon, shots) }.onSuccess { onSaved() } } }) { Text("保存") } }, dismissButton = { TextButton(onClick = onClose) { Text("取消") } })
}


private fun enqueueApk(context: android.content.Context, url: String, name: String) {
    if (url.isBlank()) return
    val request = android.app.DownloadManager.Request(android.net.Uri.parse(url))
        .setTitle(name)
        .setDescription("正在下载安装包")
        .setNotificationVisibility(android.app.DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
        .setDestinationInExternalFilesDir(context, android.os.Environment.DIRECTORY_DOWNLOADS, "$name.apk")
    val manager = context.getSystemService(android.content.Context.DOWNLOAD_SERVICE) as android.app.DownloadManager
    manager.enqueue(request)
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun DownloadsScreen(context: android.content.Context, onBack: () -> Unit) {
    val manager = remember { context.getSystemService(android.content.Context.DOWNLOAD_SERVICE) as android.app.DownloadManager }
    var items by remember { mutableStateOf<List<android.app.DownloadManager.Query>>(emptyList()) }
    var rows by remember { mutableStateOf<List<Triple<Long, String, Int>>>(emptyList()) }
    var progressMap by remember { mutableStateOf<Map<Long, Int>>(emptyMap()) }
    LaunchedEffect(Unit) {
        while (true) {
            val cursor = manager.query(android.app.DownloadManager.Query())
            val list = mutableListOf<Triple<Long, String, Int>>()
            val prog = mutableMapOf<Long, Int>()
            while (cursor.moveToNext()) {
                val id = cursor.getLong(cursor.getColumnIndexOrThrow(android.app.DownloadManager.COLUMN_ID))
                val title = cursor.getString(cursor.getColumnIndexOrThrow(android.app.DownloadManager.COLUMN_TITLE)) ?: ""
                val status = cursor.getInt(cursor.getColumnIndexOrThrow(android.app.DownloadManager.COLUMN_STATUS))
                val done = cursor.getLong(cursor.getColumnIndexOrThrow(android.app.DownloadManager.COLUMN_BYTES_DOWNLOADED_SO_FAR))
                val total = cursor.getLong(cursor.getColumnIndexOrThrow(android.app.DownloadManager.COLUMN_TOTAL_SIZE_BYTES))
                prog[id] = if (total > 0) ((done * 100) / total).toInt() else 0
                list.add(Triple(id, title, status))
            }
            cursor.close()
            rows = list.reversed()
            progressMap = prog
            kotlinx.coroutines.delay(800)
        }
    }
    Column(Modifier.fillMaxSize()) {
        TopAppBar(title = { Text("下载管理") }, navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Outlined.ArrowBack, null) } })
        if (rows.isEmpty()) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { Text("暂无下载任务") }
        } else LazyColumn(contentPadding = PaddingValues(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            items(rows, key = { it.first }) { row ->
                Card {
                    Row(Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                        Column(Modifier.weight(1f)) {
                            Text(row.second, fontWeight = FontWeight.Bold)
                            val percent = progressMap[row.first] ?: 0
                            Text(if (row.third == android.app.DownloadManager.STATUS_SUCCESSFUL) "下载完成" else if (row.third == android.app.DownloadManager.STATUS_FAILED) "下载失败" else "下载中 $percent%")
                            if (row.third != android.app.DownloadManager.STATUS_SUCCESSFUL && row.third != android.app.DownloadManager.STATUS_FAILED) {
                                LinearProgressIndicator(progress = { percent / 100f }, modifier = Modifier.fillMaxWidth().padding(top = 4.dp))
                            }
                        }
                        if (row.third == android.app.DownloadManager.STATUS_SUCCESSFUL) {
                            TextButton(onClick = {
                                val uri = manager.getUriForDownloadedFile(row.first) ?: return@TextButton
                                val intent = android.content.Intent(android.content.Intent.ACTION_VIEW)
                                    .setDataAndType(uri, "application/vnd.android.package-archive")
                                    .addFlags(android.content.Intent.FLAG_ACTIVITY_NEW_TASK or android.content.Intent.FLAG_GRANT_READ_URI_PERMISSION)
                                runCatching { context.startActivity(intent) }
                            }) { Text("安装") }
                        }
                        TextButton(onClick = { manager.remove(row.first) }) { Text("删除") }
                    }
                }
            }
        }
    }
}
