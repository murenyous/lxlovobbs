package com.bbs.lxlovo.top.ui.screens

import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import kotlinx.coroutines.launch

@Composable
fun ResetPasswordDialog(api: ApiClient, onDismiss: () -> Unit) {
    var email by remember { mutableStateOf("") }
    var code by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var message by remember { mutableStateOf<String?>(null) }
    val scope = rememberCoroutineScope()

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("找回密码") },
        text = {
            Column {
                OutlinedTextField(email, { email = it.trim() }, label = { Text("绑定邮箱") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                Spacer(Modifier.height(8.dp))
                OutlinedTextField(code, { code = it.filter { c -> c.isDigit() }.take(6) }, label = { Text("6 位验证码") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                Spacer(Modifier.height(8.dp))
                OutlinedTextField(password, { password = it }, label = { Text("新密码（至少 8 位）") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                message?.let { Text(it, modifier = Modifier.height(24.dp)) }
            }
        },
        confirmButton = {
            Button(
                enabled = !busy,
                onClick = {
                    busy = true
                    scope.launch {
                        runCatching { api.resetPassword(email, code, password) }
                            .onSuccess { message = it; onDismiss() }
                            .onFailure { message = it.message }
                        busy = false
                    }
                },
            ) { Text("重置密码") }
        },
        dismissButton = {
            TextButton(
                enabled = !busy,
                onClick = {
                    scope.launch {
                        runCatching { api.resetSend(email) }.onSuccess { message = it }.onFailure { message = it.message }
                    }
                },
            ) { Text("发送验证码") }
        },
    )
}
