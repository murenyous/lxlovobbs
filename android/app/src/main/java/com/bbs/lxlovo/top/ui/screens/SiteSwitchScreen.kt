package com.bbs.lxlovo.top.ui.screens

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.ArrowBack
import androidx.compose.material.icons.outlined.CheckCircle
import androidx.compose.material.icons.outlined.Public
import androidx.compose.material.icons.outlined.Search
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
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
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.BuildConfig
import com.bbs.lxlovo.top.data.AppPrefs
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import okhttp3.OkHttpClient
import okhttp3.Request
import org.json.JSONObject

data class SiteItem(val id: Int, val name: String, val domain: String, val description: String, val isDefault: Boolean)

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun SiteSwitchScreen(
    prefs: AppPrefs,
    onBack: () -> Unit,
    onSwitched: () -> Unit,
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var query by remember { mutableStateOf("") }
    var items by remember { mutableStateOf<List<SiteItem>>(emptyList()) }
    var loading by remember { mutableStateOf(true) }
    var switching by remember { mutableStateOf("") }
    var error by remember { mutableStateOf<String?>(null) }

    suspend fun load(keyword: String) {
        loading = true
        error = null
        runCatching {
            withContext(Dispatchers.IO) {
                val client = OkHttpClient()
                val url = BuildConfig.SITE_URL.trimEnd('/') + "/api.php?action=sites.list&q=" +
                    java.net.URLEncoder.encode(keyword, "UTF-8")
                val body = client.newCall(Request.Builder().url(url).build()).execute().use { it.body?.string().orEmpty() }
                val json = JSONObject(body)
                val arr = json.optJSONArray("items")
                buildList {
                    add(SiteItem(0, "lxlovo 主站", BuildConfig.SITE_URL.trimEnd('/'), "默认对接站点，无法删除", true))
                    for (i in 0 until (arr?.length() ?: 0)) {
                        val item = arr!!.optJSONObject(i) ?: continue
                        if (item.optBoolean("is_default")) continue
                        add(
                            SiteItem(
                                item.optInt("id"),
                                item.optString("name"),
                                item.optString("domain").trimEnd('/'),
                                item.optString("description"),
                                false,
                            )
                        )
                    }
                }
            }
        }.onSuccess { items = it }.onFailure { error = it.message ?: "站点加载失败" }
        loading = false
    }

    LaunchedEffect(query) { load(query) }

    fun switchTo(site: SiteItem) {
        if (switching.isNotEmpty()) return
        switching = site.domain
        scope.launch {
            val ok = withContext(Dispatchers.IO) {
                runCatching {
                    val url = site.domain.trimEnd('/') + "/api.php?action=site.info"
                    val body = OkHttpClient().newCall(Request.Builder().url(url).build()).execute().use { it.body?.string().orEmpty() }
                    JSONObject(body).optBoolean("ok")
                }.getOrDefault(false)
            }
            if (ok) {
                prefs.siteUrl = site.domain
                prefs.clearAuth()
                onSwitched()
            } else {
                error = "该站点无法连接或未完成认证。"
            }
            switching = ""
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("对接站点") },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "返回")
                    }
                },
            )
        },
    ) { padding ->
        Column(modifier = Modifier.fillMaxSize().padding(padding)) {
            OutlinedTextField(
                value = query,
                onValueChange = { query = it },
                modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 10.dp),
                placeholder = { Text("搜索站点名或域名") },
                leadingIcon = { Icon(Icons.Outlined.Search, contentDescription = null) },
                singleLine = true,
            )
            if (loading) {
                Row(Modifier.fillMaxWidth().padding(24.dp), horizontalArrangement = Arrangement.Center) {
                    CircularProgressIndicator()
                }
            }
            error?.let {
                Text(it, color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(horizontal = 16.dp))
            }
            LazyColumn(
                contentPadding = PaddingValues(16.dp),
                verticalArrangement = Arrangement.spacedBy(10.dp),
            ) {
                items(items, key = { it.domain }) { site ->
                    val selected = prefs.siteUrl == site.domain
                    Card(
                        modifier = Modifier.fillMaxWidth(),
                        colors = CardDefaults.cardColors(
                            containerColor = if (selected) MaterialTheme.colorScheme.primaryContainer
                            else MaterialTheme.colorScheme.surfaceContainerLow
                        ),
                    ) {
                        Row(
                            modifier = Modifier.padding(16.dp),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            Icon(Icons.Outlined.Public, contentDescription = null)
                            Spacer(Modifier.padding(6.dp))
                            Column(Modifier.weight(1f)) {
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Text(site.name, fontWeight = FontWeight.Bold)
                                    if (site.isDefault) {
                                        Text("  默认", color = MaterialTheme.colorScheme.primary, style = MaterialTheme.typography.labelSmall)
                                    }
                                }
                                Text(site.domain, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                Text(site.description, style = MaterialTheme.typography.bodySmall, maxLines = 2)
                            }
                            if (selected) {
                                Icon(Icons.Outlined.CheckCircle, contentDescription = "当前站点", tint = MaterialTheme.colorScheme.primary)
                            } else {
                                Button(
                                    onClick = { switchTo(site) },
                                    enabled = switching.isEmpty(),
                                ) {
                                    if (switching == site.domain) CircularProgressIndicator(Modifier.height(18.dp), strokeWidth = 2.dp)
                                    else Text("切换")
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}
