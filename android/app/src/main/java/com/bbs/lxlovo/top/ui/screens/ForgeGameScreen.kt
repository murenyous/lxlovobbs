package com.bbs.lxlovo.top.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.util.playClick
import androidx.compose.ui.platform.LocalContext
import com.bbs.lxlovo.top.data.ForgeState
import kotlinx.coroutines.launch

@Composable
fun ForgeGameScreen(api: ApiClient, onBack: () -> Unit) {
    var state by remember { mutableStateOf<ForgeState?>(null) }
    var busy by remember { mutableStateOf(false) }
    var message by remember { mutableStateOf<String?>(null) }
    val scope = rememberCoroutineScope()
    val context = LocalContext.current

    LaunchedEffect(Unit) { runCatching { api.forgeStatus() }.onSuccess { state = it } }

    Column(Modifier.fillMaxSize().padding(18.dp), horizontalAlignment = Alignment.CenterHorizontally) {
        Text("锻造大金币", style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Black)
        Text("开始消耗 100 金币，每次锻造消耗 20 金币", style = MaterialTheme.typography.bodySmall)
        Spacer(Modifier.height(12.dp))
        Surface(shape = RoundedCornerShape(24.dp), color = MaterialTheme.colorScheme.primaryContainer, modifier = Modifier.fillMaxWidth()) {
            Column(Modifier.padding(18.dp), horizontalAlignment = Alignment.CenterHorizontally) {
                Text("当前金币 ${state?.coins ?: 0}", style = MaterialTheme.typography.labelLarge)
                Text(state?.pot?.toString() ?: "0", style = MaterialTheme.typography.displayMedium, fontWeight = FontWeight.Black)
                Text("锻造次数 ${state?.forges ?: 0}", style = MaterialTheme.typography.labelSmall)
            }
        }
        Spacer(Modifier.height(14.dp))
        if (state?.active == true) {
            Button(onClick = {
                playClick(context)
                scope.launch {
                    busy = true
                    runCatching { api.forgeAction() }.onSuccess { state = it; message = it.message }.onFailure { message = it.message }
                    busy = false
                }
            }, enabled = !busy, modifier = Modifier.fillMaxWidth()) { Text("锻造（20 金币）") }
            Spacer(Modifier.height(8.dp))
            OutlinedButton(onClick = {
                playClick(context)
                scope.launch {
                    busy = true
                    runCatching { api.forgeCashout() }.onSuccess { state = it; message = it.message }.onFailure { message = it.message }
                    busy = false
                }
            }, enabled = !busy, modifier = Modifier.fillMaxWidth()) { Text("取出 ${state?.pot ?: 0} 金币") }
        } else {
            Button(onClick = {
                playClick(context)
                scope.launch {
                    busy = true
                    runCatching { api.forgeStart() }.onSuccess { state = it; message = it.message }.onFailure { message = it.message }
                    busy = false
                }
            }, enabled = !busy, modifier = Modifier.fillMaxWidth()) { Text("开始锻造（100 金币）") }
        }
        message?.let { Text(it, modifier = Modifier.padding(top = 10.dp), color = MaterialTheme.colorScheme.primary) }
        Spacer(Modifier.weight(1f))
        Text("失败会损失本局全部投入", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.outline)
    }
}
