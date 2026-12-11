package com.bbs.lxlovo.top.ui.screens

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.ArrowBack
import androidx.compose.material.icons.outlined.ExpandLess
import androidx.compose.material.icons.outlined.ExpandMore
import androidx.compose.animation.AnimatedVisibility
import androidx.compose.material3.Button
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.activity.compose.BackHandler
import com.bbs.lxlovo.top.BuildConfig
import com.bbs.lxlovo.top.data.AppRelease
import com.bbs.lxlovo.top.data.UpdateRepository

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun UpdateLogScreen(
    repository: UpdateRepository,
    onBack: () -> Unit,
) {
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var releases by remember { mutableStateOf<List<AppRelease>>(emptyList()) }
    var retryKey by remember { mutableIntStateOf(0) }
    var expandedId by remember { mutableStateOf<Int?>(null) }
    val uriHandler = androidx.compose.ui.platform.LocalUriHandler.current

    BackHandler(onBack = onBack)

    LaunchedEffect(retryKey) {
        loading = true
        error = null
        try {
            val info = repository.check(BuildConfig.VERSION_CODE, BuildConfig.VERSION_NAME)
            releases = info.releases
            expandedId = releases.firstOrNull { it.versionCode == BuildConfig.VERSION_CODE }?.id
                ?: releases.firstOrNull()?.id
        } catch (exception: Exception) {
            error = exception.message ?: "更新日志加载失败"
        } finally {
            loading = false
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("更新日志") },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.Outlined.ArrowBack, contentDescription = "返回")
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = MaterialTheme.colorScheme.surface.copy(alpha = 0.96f),
                ),
            )
        },
    ) { padding ->
        when {
            loading -> {
                Column(
                    modifier = Modifier.fillMaxSize().padding(padding),
                    verticalArrangement = Arrangement.Center,
                    horizontalAlignment = Alignment.CenterHorizontally,
                ) {
                    CircularProgressIndicator()
                    Spacer(Modifier.size(14.dp))
                    Text("正在加载更新日志…", color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
            }
            error != null -> {
                Column(
                    modifier = Modifier.fillMaxSize().padding(padding).padding(24.dp),
                    verticalArrangement = Arrangement.Center,
                    horizontalAlignment = Alignment.CenterHorizontally,
                ) {
                    Text(error!!, color = MaterialTheme.colorScheme.error)
                    Spacer(Modifier.size(14.dp))
                    Button(onClick = { retryKey++ }) { Text("重试") }
                }
            }
            else -> {
                LazyColumn(
                    modifier = Modifier.fillMaxSize().padding(padding),
                    contentPadding = PaddingValues(16.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp),
                ) {
                    if (releases.isEmpty()) {
                        item {
                            Text(
                                "暂无更新日志。",
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                modifier = Modifier.padding(12.dp),
                            )
                        }
                    }
                    items(releases, key = { it.id }) { release ->
                        ReleaseCard(
                            release = release,
                            expanded = expandedId == release.id,
                            onToggle = { expandedId = if (expandedId == release.id) null else release.id },
                            onDownload = {
                                if (release.downloadUrl.isNotBlank()) uriHandler.openUri(release.downloadUrl)
                            },
                        )
                    }
                }
            }
        }
    }
}

@Composable
private fun ReleaseCard(
    release: AppRelease,
    expanded: Boolean,
    onToggle: () -> Unit,
    onDownload: () -> Unit,
) {
    val isCurrent = release.versionCode == BuildConfig.VERSION_CODE
    Card(
        modifier = Modifier.fillMaxWidth().clickable(onClick = onToggle),
        colors = CardDefaults.cardColors(
            containerColor = if (isCurrent) MaterialTheme.colorScheme.primaryContainer
            else MaterialTheme.colorScheme.surfaceContainerLow,
        ),
    ) {
        Column(modifier = Modifier.padding(18.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Text(
                    "v${release.versionName}",
                    style = MaterialTheme.typography.titleLarge,
                    fontWeight = FontWeight.Bold,
                )
                Spacer(Modifier.width(8.dp))
                if (isCurrent) {
                    Surface(shape = MaterialTheme.shapes.small, color = MaterialTheme.colorScheme.primary) {
                        Text(
                            "当前版本",
                            modifier = Modifier.padding(horizontal = 8.dp, vertical = 3.dp),
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.onPrimary,
                        )
                    }
                }
                if (release.isForced) {
                    Spacer(Modifier.width(6.dp))
                    Surface(shape = MaterialTheme.shapes.small, color = MaterialTheme.colorScheme.errorContainer) {
                        Text(
                            "强制更新",
                            modifier = Modifier.padding(horizontal = 8.dp, vertical = 3.dp),
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.onErrorContainer,
                        )
                    }
                }
                Spacer(Modifier.weight(1f))
                Icon(
                    if (expanded) Icons.Outlined.ExpandLess else Icons.Outlined.ExpandMore,
                    contentDescription = if (expanded) "收起" else "展开",
                )
            }
            Text(
                text = release.publishedAt.take(10) + " · versionCode " + release.versionCode,
                style = MaterialTheme.typography.labelSmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
            AnimatedVisibility(visible = expanded) {
                Column {
                    Spacer(Modifier.size(10.dp))
                    val lines = release.changelogLines()
                    if (lines.isEmpty()) {
                        Text("本次更新暂无说明。", color = MaterialTheme.colorScheme.onSurfaceVariant)
                    } else {
                        lines.forEach { line ->
                            Row(modifier = Modifier.padding(vertical = 2.dp)) {
                                Text("•", color = MaterialTheme.colorScheme.primary)
                                Spacer(Modifier.width(7.dp))
                                Text(line, style = MaterialTheme.typography.bodyMedium)
                            }
                        }
                    }
                    Spacer(Modifier.size(12.dp))
                    OutlinedButton(onClick = onDownload, modifier = Modifier.fillMaxWidth()) {
                        Text("下载 v${release.versionName}")
                    }
                }
            }
        }
    }
}
