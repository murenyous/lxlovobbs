package com.bbs.lxlovo.top.ui.screens

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.ArrowBack
import androidx.compose.material.icons.outlined.AccessTime
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.ListItem
import androidx.compose.material3.ListItemDefaults
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Surface
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TimePicker
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.rememberTimePickerState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.AppPrefs
import com.bbs.lxlovo.top.data.User
import com.bbs.lxlovo.top.work.CheckinReminderScheduler
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun NotificationSettingsScreen(
    api: ApiClient,
    prefs: AppPrefs,
    user: User?,
    onBack: () -> Unit,
    onBackgroundNotificationsChanged: (Boolean) -> Unit,
    onUserUpdated: (User) -> Unit,
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val snackbar = remember { SnackbarHostState() }
    var notifyComment by remember { mutableStateOf(user?.notifyComment ?: true) }
    var notifyMention by remember { mutableStateOf(user?.notifyMention ?: true) }
    var notifyMessage by remember { mutableStateOf(user?.notifyMessage ?: true) }
    var notifySystem by remember { mutableStateOf(user?.notifySystem ?: true) }
    var notifyEmail by remember { mutableStateOf(user?.notifyEmail ?: true) }
    var background by remember { mutableStateOf(prefs.backgroundNotifications) }
    var reminder by remember { mutableStateOf(prefs.checkinReminderEnabled) }
    var reminderMinutes by remember { mutableIntStateOf(prefs.checkinReminderMinutes) }
    var reminderApp by remember { mutableStateOf(prefs.checkinReminderApp) }
    var reminderEmail by remember { mutableStateOf(prefs.checkinReminderEmail) }
    var timeDialog by remember { mutableStateOf(false) }
    var saving by remember { mutableStateOf(false) }

    fun save() {
        val current = user ?: return
        if (saving) return
        saving = true
        prefs.checkinReminderEnabled = reminder
        prefs.checkinReminderMinutes = reminderMinutes
        prefs.checkinReminderApp = reminderApp
        prefs.checkinReminderEmail = reminderEmail
        if (reminder) CheckinReminderScheduler.schedule(context) else CheckinReminderScheduler.cancel(context)
        scope.launch {
            try {
                val updated = api.updateProfile(
                    current.bio,
                    current.showOfficialBadge,
                    notifyComment,
                    notifyMention,
                    notifyMessage,
                    notifySystem,
                    notifyEmail,
                    current.showFollowing,
                    current.showFollowers,
                    current.showFavorites,
                )
                onUserUpdated(updated)
                snackbar.showSnackbar("消息设置已保存")
            } catch (exception: Exception) {
                snackbar.showSnackbar(exception.message ?: "保存失败")
            } finally {
                saving = false
            }
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("消息设置") },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "返回")
                    }
                },
            )
        },
        snackbarHost = { SnackbarHost(snackbar) },
    ) { padding ->
        LazyColumn(
            modifier = Modifier.fillMaxSize().padding(padding),
            contentPadding = PaddingValues(16.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            item {
                SettingsCard {
                    Text(
                        "站内提醒",
                        modifier = Modifier.padding(start = 16.dp, top = 14.dp, bottom = 4.dp),
                        style = MaterialTheme.typography.titleSmall,
                        color = MaterialTheme.colorScheme.primary,
                    )
                    SwitchItem("评论与回复", notifyComment) { notifyComment = it }
                    SwitchItem("提到我", notifyMention) { notifyMention = it }
                    SwitchItem("私信", notifyMessage) { notifyMessage = it }
                    SwitchItem("系统消息", notifySystem) { notifySystem = it }
                    SwitchItem("邮件提醒", notifyEmail) { notifyEmail = it }
                }
            }
            item {
                SettingsCard {
                    Text(
                        "后台与签到提醒",
                        modifier = Modifier.padding(start = 16.dp, top = 14.dp, bottom = 4.dp),
                        style = MaterialTheme.typography.titleSmall,
                        color = MaterialTheme.colorScheme.primary,
                    )
                    SwitchItem("后台消息提醒", background) {
                        background = it
                        prefs.backgroundNotifications = it
                        onBackgroundNotificationsChanged(it)
                    }
                    SwitchItem("每日签到提醒", reminder) {
                        reminder = it
                        if (it) CheckinReminderScheduler.schedule(context) else CheckinReminderScheduler.cancel(context)
                    }
                    ListItem(
                        headlineContent = { Text("提醒时间") },
                        supportingContent = { Text(String.format("%02d:%02d", reminderMinutes / 60, reminderMinutes % 60)) },
                        leadingContent = { Icon(Icons.Outlined.AccessTime, contentDescription = null) },
                        trailingContent = { TextButton(onClick = { timeDialog = true }) { Text("修改") } },
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                    SwitchItem("软件通知", reminderApp) { reminderApp = it }
                    SwitchItem("邮箱通知", reminderEmail) { reminderEmail = it }
                }
            }
            item {
                Button(
                    onClick = ::save,
                    modifier = Modifier.fillMaxWidth(),
                    enabled = !saving && user != null,
                ) {
                    if (saving) CircularProgressIndicator(Modifier.padding(end = 8.dp), strokeWidth = 2.dp)
                    Text(if (saving) "保存中…" else "保存设置")
                }
            }
        }
    }

    if (timeDialog) {
        val state = rememberTimePickerState(reminderMinutes / 60, reminderMinutes % 60, true)
        AlertDialog(
            onDismissRequest = { timeDialog = false },
            title = { Text("选择每日提醒时间") },
            text = { TimePicker(state = state) },
            confirmButton = {
                TextButton(onClick = {
                    reminderMinutes = state.hour * 60 + state.minute
                    timeDialog = false
                    if (reminder) CheckinReminderScheduler.schedule(context)
                }) { Text("确定") }
            },
            dismissButton = { TextButton(onClick = { timeDialog = false }) { Text("取消") } },
        )
    }
}

@Composable
private fun SettingsCard(content: @Composable () -> Unit) {
    Surface(
        modifier = Modifier.fillMaxWidth(),
        shape = androidx.compose.foundation.shape.RoundedCornerShape(24.dp),
        color = MaterialTheme.colorScheme.surfaceContainerLow,
    ) {
        Column { content() }
    }
}

@Composable
private fun SwitchItem(title: String, checked: Boolean, onChange: (Boolean) -> Unit) {
    ListItem(
        headlineContent = { Text(title) },
        trailingContent = { Switch(checked = checked, onCheckedChange = onChange) },
        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
    )
}
