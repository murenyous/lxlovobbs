package com.bbs.lxlovo.top.ui.screens

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.ArrowBack
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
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
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.LegalData
import com.bbs.lxlovo.top.ui.ErrorBox
import com.bbs.lxlovo.top.ui.HtmlContent
import com.bbs.lxlovo.top.ui.LoadingBox

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun LegalScreen(
    api: ApiClient,
    onBack: () -> Unit,
) {
    var data by remember { mutableStateOf<LegalData?>(null) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var section by remember { mutableStateOf("privacy") }

    LaunchedEffect(Unit) {
        loading = true
        try {
            data = api.legal()
        } catch (exception: Exception) {
            error = exception.message ?: "条款加载失败。"
        } finally {
            loading = false
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("隐私与条款") },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.Outlined.ArrowBack, contentDescription = "返回")
                    }
                },
            )
        },
    ) { padding ->
        when {
            loading -> LoadingBox(Modifier.padding(padding))
            error != null -> Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                ErrorBox(error!!)
            }
            data == null -> Text("暂无内容", modifier = Modifier.padding(padding).padding(24.dp))
            else -> {
                val legal = data!!
                Column(
                    modifier = Modifier
                        .fillMaxSize()
                        .padding(padding)
                        .verticalScroll(rememberScrollState())
                        .padding(16.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp),
                ) {
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        FilterChip(
                            selected = section == "privacy",
                            onClick = { section = "privacy" },
                            label = { Text("隐私政策") },
                        )
                        FilterChip(
                            selected = section == "terms",
                            onClick = { section = "terms" },
                            label = { Text("用户协议") },
                        )
                        FilterChip(
                            selected = section == "disclaimer",
                            onClick = { section = "disclaimer" },
                            label = { Text("免责声明") },
                        )
                    }
                    if (legal.updatedAt.isNotBlank()) {
                        Text(
                            "更新于 ${legal.updatedAt.take(10)}",
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.outline,
                        )
                    }
                    Card(
                        modifier = Modifier.fillMaxWidth(),
                        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceContainerLow),
                        shape = androidx.compose.foundation.shape.RoundedCornerShape(22.dp),
                    ) {
                        Column(modifier = Modifier.padding(18.dp)) {
                            val html = when (section) {
                                "terms" -> legal.terms
                                "disclaimer" -> legal.disclaimer
                                else -> legal.privacy
                            }
                            HtmlContent(html.ifBlank { "<p>站点尚未填写该条款。</p>" })
                        }
                    }
                }
            }
        }
    }
}
