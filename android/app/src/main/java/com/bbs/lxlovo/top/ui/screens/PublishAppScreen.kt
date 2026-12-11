package com.bbs.lxlovo.top.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.ArrowBack
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PublishAppScreen(api: ApiClient, onBack: () -> Unit, onPublished: () -> Unit) {
    var name by remember { mutableStateOf("") }
    var icon by remember { mutableStateOf("") }
    var summary by remember { mutableStateOf("") }
    var description by remember { mutableStateOf("") }
    var version by remember { mutableStateOf("1.0.0") }
    var channel by remember { mutableStateOf("官方版") }
    var url by remember { mutableStateOf("") }
    var size by remember { mutableStateOf("") }
    var changelog by remember { mutableStateOf("") }
    var screenshots by remember { mutableStateOf("") }
    var lzAccount by remember { mutableStateOf("") }
    var lzPassword by remember { mutableStateOf("") }
    var lzCookie by remember { mutableStateOf("") }
    var lzShare by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var message by remember { mutableStateOf<String?>(null) }
    val scope = rememberCoroutineScope()
    val lanzouPicker = androidx.activity.compose.rememberLauncherForActivityResult(androidx.activity.result.contract.ActivityResultContracts.GetContent()) { uri ->
        if (uri != null) scope.launch { runCatching { val u = api.lanzouUpload(uri); url = u; message = "已上传蓝奏云并回填地址" }.onFailure { message = it.message } }
    }
    val apkPicker = androidx.activity.compose.rememberLauncherForActivityResult(androidx.activity.result.contract.ActivityResultContracts.GetContent()) { uri ->
        if (uri != null) scope.launch { runCatching { val (u, s) = api.uploadApk(uri); url = u; size = s; message = "APK 已上传" }.onFailure { message = it.message } }
    }

    Scaffold(topBar = {
        TopAppBar(title = { Text("发布应用") }, navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Outlined.ArrowBack, null) } })
    }) { padding ->
        Column(Modifier.fillMaxSize().padding(padding).verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            OutlinedTextField(name, { name = it }, label = { Text("应用名称") }, modifier = Modifier.fillMaxWidth())
            OutlinedTextField(icon, { icon = it }, label = { Text("图标地址") }, modifier = Modifier.fillMaxWidth())
            OutlinedTextField(summary, { summary = it }, label = { Text("简介") }, modifier = Modifier.fillMaxWidth())
            OutlinedTextField(description, { description = it }, label = { Text("详细介绍") }, modifier = Modifier.fillMaxWidth(), minLines = 4)
            OutlinedTextField(version, { version = it }, label = { Text("版本号") }, modifier = Modifier.fillMaxWidth())
            OutlinedTextField(channel, { channel = it }, label = { Text("版本类型（官方版/修改版等）") }, modifier = Modifier.fillMaxWidth())
            OutlinedTextField(url, { url = it }, label = { Text("下载地址") }, modifier = Modifier.fillMaxWidth())
            OutlinedTextField(size, { size = it }, label = { Text("软件大小") }, modifier = Modifier.fillMaxWidth())
            OutlinedTextField(screenshots, { screenshots = it }, label = { Text("截图地址（逗号分隔）") }, modifier = Modifier.fillMaxWidth())
            OutlinedButton(onClick = { apkPicker.launch("application/vnd.android.package-archive") }, modifier = Modifier.fillMaxWidth()) { Text("选择本地 APK 上传") }
            OutlinedTextField(changelog, { changelog = it }, label = { Text("更新日志") }, modifier = Modifier.fillMaxWidth(), minLines = 3)
            message?.let { Text(it) }
            Text("蓝奏云账号（可选）", style = MaterialTheme.typography.titleSmall)
            OutlinedTextField(lzAccount, { lzAccount = it }, label = { Text("账号") }, modifier = Modifier.fillMaxWidth())
            OutlinedTextField(lzPassword, { lzPassword = it }, label = { Text("密码") }, modifier = Modifier.fillMaxWidth())
            OutlinedTextField(lzCookie, { lzCookie = it }, label = { Text("Cookie（可替代账号密码）") }, modifier = Modifier.fillMaxWidth())
            OutlinedTextField(lzShare, { lzShare = it }, label = { Text("蓝奏云分享链接/直链") }, modifier = Modifier.fillMaxWidth())
            OutlinedButton(onClick = { scope.launch { runCatching { api.lanzouLogin(lzAccount, lzPassword) }.onSuccess { message = it }.onFailure { message = it.message } } }, modifier = Modifier.fillMaxWidth()) { Text("登录蓝奏云并保存 Cookie") }
            OutlinedButton(onClick = { lanzouPicker.launch("application/vnd.android.package-archive") }, modifier = Modifier.fillMaxWidth()) { Text("上传 APK 到蓝奏云并回填") }
            OutlinedButton(onClick = { scope.launch { runCatching { api.saveLanzou(lzAccount, lzPassword, lzCookie, lzShare) }.onSuccess { message = it }.onFailure { message = it.message } } }, modifier = Modifier.fillMaxWidth()) { Text("保存蓝奏云信息") }
            Button(enabled = !busy, onClick = {
                scope.launch {
                    busy = true
                    runCatching {
                        api.createApp(name, icon, summary, description, version, channel, url, size, changelog, screenshots)
                    }.onSuccess { message = "发布成功"; onPublished() }.onFailure { message = it.message }
                    busy = false
                }
            }, modifier = Modifier.fillMaxWidth()) { Text(if (busy) "发布中…" else "发布应用") }
        }
    }
}
