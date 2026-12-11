package com.bbs.lxlovo.top.ui

import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.ReportOutcome
import kotlinx.coroutines.launch

/**
 * 举报帖子 / 用户的通用对话框。
 * 调用 report.create（ai_check=1），AI 初审未通过时可申请人工审核（report.appeal）。
 */
@Composable
fun ReportDialog(
    api: ApiClient,
    type: String,
    targetId: Int,
    targetName: String,
    onDismiss: () -> Unit,
) {
    val scope = rememberCoroutineScope()
    var reason by remember { mutableStateOf("") }
    var contact by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var outcome by remember { mutableStateOf<ReportOutcome?>(null) }
    var appealBusy by remember { mutableStateOf(false) }
    var appealMessage by remember { mutableStateOf<String?>(null) }
    val typeLabel = if (type == "user") "用户" else "帖子"
    val title = if (type == "user") "举报用户" else "举报帖子"

    fun submit() {
        if (busy) return
        if (reason.trim().length < 4) {
            error = "请填写至少 4 个字的举报原因。"
            return
        }
        busy = true
        error = null
        scope.launch {
            try {
                outcome = api.reportCreate(
                    type = type,
                    targetId = targetId,
                    reason = reason.trim(),
                    contact = contact.trim(),
                )
            } catch (exception: Exception) {
                error = exception.message ?: "举报提交失败，请稍后再试。"
            } finally {
                busy = false
            }
        }
    }

    fun appeal() {
        if (appealBusy) return
        appealBusy = true
        error = null
        scope.launch {
            try {
                appealMessage = api.reportAppeal(
                    type = type,
                    targetId = targetId,
                    reason = reason.trim().ifBlank { "对 AI 初审结果有异议，申请人工复核。" },
                    contact = contact.trim(),
                    reportId = outcome?.reportId ?: 0,
                )
            } catch (exception: Exception) {
                error = exception.message ?: "申请人工审核失败。"
            } finally {
                appealBusy = false
            }
        }
    }

    AlertDialog(
        onDismissRequest = { if (!busy && !appealBusy) onDismiss() },
        title = { Text(title) },
        text = {
            Column(modifier = Modifier.verticalScroll(rememberScrollState())) {
                Text(
                    "举报对象：$targetName",
                    style = MaterialTheme.typography.labelMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                )
                Spacer(Modifier.height(10.dp))
                if (outcome == null) {
                    OutlinedTextField(
                        value = reason,
                        onValueChange = { reason = it.take(500) },
                        label = { Text("举报原因") },
                        placeholder = { Text("请描述违规情况，例如广告、辱骂、侵权…") },
                        modifier = Modifier.fillMaxWidth(),
                        minLines = 3,
                        maxLines = 6,
                        shape = RoundedCornerShape(16.dp),
                    )
                    Spacer(Modifier.height(10.dp))
                    OutlinedTextField(
                        value = contact,
                        onValueChange = { contact = it.take(120) },
                        label = { Text("联系方式（可选）") },
                        placeholder = { Text("邮箱 / QQ，便于人工回访") },
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth(),
                        shape = RoundedCornerShape(16.dp),
                    )
                    Spacer(Modifier.height(8.dp))
                    Text(
                        "提交后会先进行 AI 初审，结果仅供参考，最终以管理员处理为准。",
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.outline,
                    )
                } else {
                    val result = outcome!!
                    val passed = result.aiPassed
                    Surface(
                        modifier = Modifier.fillMaxWidth(),
                        shape = RoundedCornerShape(16.dp),
                        color = if (passed) {
                            MaterialTheme.colorScheme.secondaryContainer
                        } else {
                            MaterialTheme.colorScheme.errorContainer
                        },
                    ) {
                        Column(modifier = Modifier.padding(14.dp)) {
                            Text(
                                when {
                                    !result.aiChecked -> "举报已提交"
                                    passed -> "AI 初审已通过"
                                    else -> "AI 初审未通过"
                                },
                                style = MaterialTheme.typography.titleSmall,
                                fontWeight = FontWeight.Bold,
                                color = if (passed) {
                                    MaterialTheme.colorScheme.onSecondaryContainer
                                } else {
                                    MaterialTheme.colorScheme.onErrorContainer
                                },
                            )
                            if (result.message.isNotBlank()) {
                                Spacer(Modifier.height(4.dp))
                                Text(
                                    result.message,
                                    style = MaterialTheme.typography.bodySmall,
                                    color = if (passed) {
                                        MaterialTheme.colorScheme.onSecondaryContainer
                                    } else {
                                        MaterialTheme.colorScheme.onErrorContainer
                                    },
                                )
                            }
                            if (result.detail.isNotBlank()) {
                                Spacer(Modifier.height(4.dp))
                                Text(
                                    result.detail,
                                    style = MaterialTheme.typography.bodySmall,
                                    color = if (passed) {
                                        MaterialTheme.colorScheme.onSecondaryContainer
                                    } else {
                                        MaterialTheme.colorScheme.onErrorContainer
                                    },
                                )
                            }
                        }
                    }
                    if (!passed && result.canAppeal && appealMessage == null) {
                        Spacer(Modifier.height(10.dp))
                        Text(
                            "如对结果有异议，可申请人工审核。",
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                        Spacer(Modifier.height(6.dp))
                        TextButton(onClick = ::appeal, enabled = !appealBusy) {
                            if (appealBusy) {
                                CircularProgressIndicator(Modifier.height(16.dp), strokeWidth = 2.dp)
                            } else {
                                Text("申请人工审核")
                            }
                        }
                    }
                    appealMessage?.let { message ->
                        Spacer(Modifier.height(8.dp))
                        Text(
                            message,
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.primary,
                        )
                    }
                }
                error?.let { message ->
                    Spacer(Modifier.height(8.dp))
                    Text(
                        message,
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.error,
                    )
                }
            }
        },
        confirmButton = {
            if (outcome == null) {
                Button(onClick = ::submit, enabled = !busy) {
                    if (busy) {
                        CircularProgressIndicator(
                            Modifier
                                .height(16.dp)
                                .padding(end = 4.dp),
                            strokeWidth = 2.dp,
                        )
                    } else {
                        Text("提交举报")
                    }
                }
            } else {
                Button(onClick = onDismiss, enabled = !appealBusy) { Text("关闭") }
            }
        },
        dismissButton = {
            if (outcome == null) {
                TextButton(onClick = onDismiss, enabled = !busy) { Text("取消") }
            }
        },
    )
}
