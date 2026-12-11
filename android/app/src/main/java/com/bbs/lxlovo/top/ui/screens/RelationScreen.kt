package com.bbs.lxlovo.top.ui.screens

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.ArrowBack
import androidx.compose.material3.Button
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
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
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.RelationData
import com.bbs.lxlovo.top.ui.LxlovoAvatar
import com.bbs.lxlovo.top.data.User
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun RelationScreen(api: ApiClient, currentUser: User?, onBack: () -> Unit, onUserUpdated: () -> Unit) {
    val scope = rememberCoroutineScope()
    var data by remember { mutableStateOf<RelationData?>(null) }
    var target by remember { mutableStateOf("") }
    var message by remember { mutableStateOf<String?>(null) }
    var busy by remember { mutableStateOf(false) }

    suspend fun reload() {
        runCatching { api.relationStatus() }.onSuccess { data = it }.onFailure { message = it.message }
    }
    LaunchedEffect(Unit) { reload() }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("账号关联") },
                navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "返回") } },
            )
        },
    ) { padding ->
        Column(Modifier.fillMaxSize().padding(padding).padding(16.dp)) {
            data?.let { rel ->
                Surface(shape = RoundedCornerShape(24.dp), color = MaterialTheme.colorScheme.primaryContainer, modifier = Modifier.fillMaxWidth()) {
                    Column(Modifier.padding(18.dp)) {
                        if (rel.partner != null && rel.active) {
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                if (currentUser != null) LxlovoAvatar(currentUser, 54)
                                Text("  ❤  ", style = MaterialTheme.typography.headlineSmall)
                                LxlovoAvatar(User(id = rel.partner.id, username = rel.partner.username, avatarUrl = rel.partner.avatarUrl), 54)
                            }
                            Spacer(Modifier.height(10.dp))
                            Text("与 ${rel.partner.username} 的关联", fontWeight = FontWeight.Bold)
                            Text("亲密度 ${rel.closeness} · Lv.${rel.level}")
                            Text("距离下一级还需 ${rel.nextNeed}", style = MaterialTheme.typography.labelSmall)
                        } else if (rel.pending) {
                            Text(if (rel.requestedByMe) "等待对方同意关联申请" else "${rel.partner?.username ?: "对方"} 请求与你关联")
                            if (!rel.requestedByMe) {
                                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                    Button(onClick = { scope.launch { runCatching { api.respondRelation(true) }; reload() } }) { Text("同意") }
                                    Button(onClick = { scope.launch { runCatching { api.respondRelation(false) }; reload() } }) { Text("拒绝") }
                                }
                            }
                        } else {
                            Text("还没有关联账号", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                            Text("需要先购买「此刻唯一」道具（${rel.price} 积分）", style = MaterialTheme.typography.bodySmall)
                            Spacer(Modifier.height(8.dp))
                            Button(onClick = { scope.launch { busy = true; runCatching { api.buyRelationItem() }.onSuccess { message = it; reload() }.onFailure { message = it.message }; busy = false } }, enabled = !busy) {
                                Text("购买此刻唯一")
                            }
                            Spacer(Modifier.height(8.dp))
                            OutlinedTextField(target, { target = it }, label = { Text("对方用户名或 ID") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                            Spacer(Modifier.height(8.dp))
                            Button(onClick = { scope.launch { busy = true; runCatching { api.requestRelation(target.trim()) }.onSuccess { message = it; reload() }.onFailure { message = it.message }; busy = false } }, enabled = !busy && rel.tokens > 0 && target.isNotBlank()) {
                                Text(if (rel.tokens > 0) "发送关联申请" else "请先购买道具")
                            }
                        }
                        if (rel.active) {
                            Spacer(Modifier.height(10.dp))
                            Button(onClick = { scope.launch { busy = true; runCatching { data = api.boostRelation() }.onFailure { message = it.message }; busy = false; onUserUpdated() } }, enabled = !busy) {
                                Text("提升亲密度（${rel.boostPrice} 金币 +${rel.boostAmount}）")
                            }
                        }
                    }
                }
            }
            message?.let { Text(it, modifier = Modifier.padding(top = 10.dp), color = MaterialTheme.colorScheme.primary) }
        }
    }
}
