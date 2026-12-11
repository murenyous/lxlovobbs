package com.bbs.lxlovo.top.ui.screens

import android.Manifest
import android.content.pm.PackageManager
import android.media.MediaRecorder
import android.net.Uri
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.offset
import androidx.compose.ui.platform.LocalContext
import androidx.core.content.ContextCompat
import com.bbs.lxlovo.top.util.openUrl
import coil.compose.AsyncImage
import java.io.File
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.imePadding
import androidx.compose.material3.TextButton
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.ArrowBack
import androidx.compose.material.icons.outlined.Add
import androidx.compose.material.icons.outlined.PlayArrow
import androidx.compose.material.icons.outlined.Check
import androidx.compose.material.icons.outlined.MoreVert
import androidx.compose.material.icons.outlined.Send
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilledIconButton
import androidx.compose.material3.FilledTonalButton
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextField
import androidx.compose.material3.TextFieldDefaults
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
import androidx.compose.ui.focus.onFocusChanged
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.unit.dp
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.compose.LocalLifecycleOwner
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.AppPrefs
import com.bbs.lxlovo.top.data.MessageItem
import com.bbs.lxlovo.top.data.MessageThread
import com.bbs.lxlovo.top.data.User
import com.bbs.lxlovo.top.ui.EmptyBox
import com.bbs.lxlovo.top.ui.ErrorBox
import com.bbs.lxlovo.top.ui.LoadingBox
import com.bbs.lxlovo.top.ui.LxlovoAvatar
import com.bbs.lxlovo.top.ui.formatTime
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch

private const val THREAD_POLL_INTERVAL_MS = 5_000L

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun MessageThreadScreen(
    api: ApiClient,
    userId: Int,
    currentUser: User,
    prefs: AppPrefs,
    onBack: () -> Unit,
) {
    val scope = rememberCoroutineScope()
    val listState = rememberLazyListState()
    val lifecycleOwner = LocalLifecycleOwner.current
    var data by remember { mutableStateOf<MessageThread?>(null) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var text by remember { mutableStateOf("") }
    var sending by remember { mutableStateOf(false) }
    var menuOpen by remember { mutableStateOf(false) }
    var inputFocused by remember { mutableStateOf(false) }
    val context = LocalContext.current
    var attachOpen by remember { mutableStateOf(false) }
    var voiceMode by remember { mutableStateOf(false) }
    var recording by remember { mutableStateOf(false) }
    var uploadingMedia by remember { mutableStateOf(false) }
    var mediaError by remember { mutableStateOf<String?>(null) }
    var recorder by remember { mutableStateOf<MediaRecorder?>(null) }
    var recordFile by remember { mutableStateOf<File?>(null) }
    val imagePicker = rememberLauncherForActivityResult(ActivityResultContracts.GetContent()) { uri ->
        if (uri != null && data != null) {
            scope.launch {
                uploadingMedia = true
                runCatching {
                    val url = api.uploadPostImage(uri)
                    api.sendMessage(userId, "", type = "image", media = url)
                }.onSuccess { message ->
                    data = data?.copy(items = data!!.items + message)
                }.onFailure { mediaError = it.message }
                uploadingMedia = false
            }
        }
    }
    val audioPermission = rememberLauncherForActivityResult(ActivityResultContracts.RequestPermission()) { granted ->
        if (!granted) mediaError = "需要麦克风权限才能发送语音。"
    }
    fun startRecording() {
        if (ContextCompat.checkSelfPermission(context, Manifest.permission.RECORD_AUDIO) != PackageManager.PERMISSION_GRANTED) {
            audioPermission.launch(Manifest.permission.RECORD_AUDIO)
            return
        }
        runCatching {
            val file = File(context.cacheDir, "voice-${System.currentTimeMillis()}.m4a")
            val rec = if (android.os.Build.VERSION.SDK_INT >= 31) MediaRecorder(context) else @Suppress("DEPRECATION") MediaRecorder()
            rec.setAudioSource(MediaRecorder.AudioSource.MIC)
            rec.setOutputFormat(MediaRecorder.OutputFormat.MPEG_4)
            rec.setAudioEncoder(MediaRecorder.AudioEncoder.AAC)
            rec.setMaxDuration(60000)
            rec.setOutputFile(file.absolutePath)
            rec.prepare()
            rec.start()
            recorder = rec
            recordFile = file
            recording = true
        }.onFailure { mediaError = it.message }
    }
    fun stopRecording(sendIt: Boolean) {
        val file = recordFile
        runCatching { recorder?.stop() }
        runCatching { recorder?.release() }
        recorder = null
        recording = false
        if (!sendIt || file == null) return
        scope.launch {
            uploadingMedia = true
            runCatching {
                val url = api.uploadVoice(Uri.fromFile(file))
                api.sendMessage(userId, "", type = "voice", media = url, duration = 60)
            }.onSuccess { message -> data = data?.copy(items = data!!.items + message) }
                .onFailure { mediaError = it.message }
            uploadingMedia = false
        }
    }
    var showOtherAvatar by remember { mutableStateOf(prefs.chatShowOtherAvatar) }
    var showSelfAvatar by remember { mutableStateOf(prefs.chatShowSelfAvatar) }
    var showTime by remember { mutableStateOf(prefs.chatShowTime) }
    var remark by remember { mutableStateOf("") }
    var remarkOpen by remember { mutableStateOf(false) }
    var remarkDraft by remember { mutableStateOf("") }
    var reportOpen by remember { mutableStateOf(false) }
    var reportReason by remember { mutableStateOf("") }
    var reportBusy by remember { mutableStateOf(false) }
    var actionMessage by remember { mutableStateOf<String?>(null) }

    LaunchedEffect(userId) {
        loading = true
        error = null
        try {
            data = api.thread(userId)
            remark = api.messageRemark(userId)
        } catch (exception: Exception) {
            error = exception.message ?: "会话加载失败。"
        } finally {
            loading = false
        }
    }

    // 页面可见时每 5 秒刷新当前会话；离开页面后协程自动取消。
    LaunchedEffect(userId, lifecycleOwner) {
        while (true) {
            delay(THREAD_POLL_INTERVAL_MS)
            if (!lifecycleOwner.lifecycle.currentState.isAtLeast(Lifecycle.State.RESUMED)) continue
            try {
                val fresh = api.thread(userId)
                if (fresh.items.size != (data?.items?.size ?: 0) || sending) {
                    data = fresh
                } else {
                    data = data?.copy(user = fresh.user)
                }
            } catch (_: Exception) {
                // 轮询失败保持现状，不打断正在输入的内容。
            }
        }
    }

    LaunchedEffect(data?.items?.size) {
        val size = data?.items?.size ?: 0
        if (size > 0) {
            listState.animateScrollToItem(size - 1)
        }
    }

    fun send() {
        val content = text.trim()
        if (content.isBlank() || sending) return
        sending = true
        scope.launch {
            try {
                val message = api.sendMessage(userId, content)
                val current = data
                data = if (current != null) {
                    current.copy(items = current.items + message)
                } else {
                    MessageThread(User(id = userId), listOf(message))
                }
                text = ""
            } catch (exception: Exception) {
                error = exception.message
            } finally {
                sending = false
            }
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        if (data?.user != null) {
                            LxlovoAvatar(data!!.user, 32)
                            Spacer(Modifier.width(9.dp))
                        }
                        Column {
                            Text(remark.ifBlank { data?.user?.username ?: "私信" })
                            Text(
                                if (data?.user?.online == true) "在线" else "lxlovo 私信",
                                style = MaterialTheme.typography.labelSmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                    }
                },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.Outlined.ArrowBack, contentDescription = "返回")
                    }
                },
                actions = {
                    Box {
                        IconButton(onClick = { menuOpen = true }) {
                            Icon(Icons.Outlined.MoreVert, contentDescription = "聊天设置")
                        }
                        DropdownMenu(expanded = menuOpen, onDismissRequest = { menuOpen = false }) {
                            ChatSettingItem("显示对方头像", showOtherAvatar) {
                                showOtherAvatar = it
                                prefs.chatShowOtherAvatar = it
                            }
                            ChatSettingItem("显示自己头像", showSelfAvatar) {
                                showSelfAvatar = it
                                prefs.chatShowSelfAvatar = it
                            }
                            ChatSettingItem("显示时间", showTime) {
                                showTime = it
                                prefs.chatShowTime = it
                            }
                            androidx.compose.material3.HorizontalDivider()
                            DropdownMenuItem(
                                text = { Text("设置备注") },
                                onClick = {
                                    menuOpen = false
                                    remarkDraft = remark
                                    remarkOpen = true
                                },
                            )
                            DropdownMenuItem(
                                text = { Text("举报聊天记录") },
                                onClick = {
                                    menuOpen = false
                                    reportOpen = true
                                },
                            )
                        }
                    }
                },
            )
        },
        bottomBar = {
            Surface(tonalElevation = 3.dp, color = MaterialTheme.colorScheme.surface) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .navigationBarsPadding()
                        .imePadding()
                        .padding(horizontal = 12.dp, vertical = 8.dp),
                    verticalAlignment = Alignment.Bottom,
                ) {
                    Box {
                        IconButton(onClick = { attachOpen = true }) {
                            Icon(Icons.Outlined.Add, contentDescription = "更多功能")
                        }
                        DropdownMenu(expanded = attachOpen, onDismissRequest = { attachOpen = false }) {
                            DropdownMenuItem(text = { Text("发送图片") }, onClick = {
                                attachOpen = false
                                imagePicker.launch("image/*")
                            })
                            DropdownMenuItem(text = { Text(if (voiceMode) "切换为文字输入" else "切换为语音输入") }, onClick = {
                                attachOpen = false
                                voiceMode = !voiceMode
                            })
                            DropdownMenuItem(text = { Text("语音通话") }, onClick = {
                                attachOpen = false
                                val room = "https://meet.jit.si/lxlovo-${minOf(currentUser.id, userId)}-${maxOf(currentUser.id, userId)}#config.startWithVideoMuted=true"
                                scope.launch {
                                    runCatching { api.sendMessage(userId, room, type = "call") }
                                    openUrl(context, room, true)
                                }
                            })
                            DropdownMenuItem(text = { Text("视频通话") }, onClick = {
                                attachOpen = false
                                val room = "https://meet.jit.si/lxlovo-${minOf(currentUser.id, userId)}-${maxOf(currentUser.id, userId)}#config.startWithVideoMuted=false"
                                scope.launch {
                                    runCatching { api.sendMessage(userId, room, type = "call") }
                                    openUrl(context, room, true)
                                }
                            })
                        }
                    }
                    if (voiceMode) {
                        Button(
                            onClick = { if (!recording) startRecording() else stopRecording(true) },
                            modifier = Modifier.weight(1f).padding(bottom = 2.dp),
                        ) {
                            Text(if (recording) "停止并发送语音" else "开始录音（最长 60 秒）")
                        }
                    } else {
                    Surface(
                        modifier = Modifier.weight(1f),
                        shape = RoundedCornerShape(24.dp),
                        color = if (inputFocused) {
                            MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.45f)
                        } else {
                            MaterialTheme.colorScheme.surfaceContainerHigh
                        },
                    ) {
                        TextField(
                            value = text,
                            onValueChange = { text = it.take(1000) },
                            modifier = Modifier
                                .fillMaxWidth()
                                .onFocusChanged { inputFocused = it.isFocused },
                            placeholder = { Text("输入私信…") },
                            maxLines = 4,
                            keyboardOptions = KeyboardOptions(imeAction = ImeAction.Send),
                            keyboardActions = KeyboardActions(onSend = { send() }),
                            colors = TextFieldDefaults.colors(
                                focusedContainerColor = Color.Transparent,
                                unfocusedContainerColor = Color.Transparent,
                                disabledContainerColor = Color.Transparent,
                                focusedIndicatorColor = Color.Transparent,
                                unfocusedIndicatorColor = Color.Transparent,
                                disabledIndicatorColor = Color.Transparent,
                            ),
                        )
                    }
                    }
                    Spacer(Modifier.width(8.dp))
                    FilledIconButton(
                        onClick = ::send,
                        enabled = text.isNotBlank() && !sending,
                        modifier = Modifier.padding(bottom = 2.dp),
                    ) {
                        if (sending) {
                            CircularProgressIndicator(Modifier.size(20.dp), strokeWidth = 2.dp)
                        } else {
                            Icon(Icons.Outlined.Send, contentDescription = "发送")
                        }
                    }
                }
            }
        },
    ) { padding ->
        when {
            loading && data == null -> LoadingBox(Modifier.padding(padding))
            error != null && data == null -> Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                ErrorBox(error!!)
            }
            data == null || data!!.items.isEmpty() -> EmptyBox("还没有消息，打个招呼吧。", Modifier.fillMaxSize().padding(padding))
            else -> LazyColumn(
                state = listState,
                modifier = Modifier.fillMaxSize().padding(padding),
                contentPadding = PaddingValues(horizontal = 12.dp, vertical = 12.dp),
                verticalArrangement = Arrangement.spacedBy(10.dp),
            ) {
                items(data!!.items, key = { it.id }) { message ->
                    val mine = message.senderId == currentUser.id
                    MessageBubble(
                        message = message,
                        mine = mine,
                        avatarUrl = if (mine) currentUser.avatarUrl else data!!.user.avatarUrl,
                        username = if (mine) currentUser.username else data!!.user.username,
                        showAvatar = if (mine) showSelfAvatar else showOtherAvatar,
                        showTime = showTime,
                    )
                }
            }
        }
    }

    if (remarkOpen) {
        AlertDialog(
            onDismissRequest = { remarkOpen = false },
            title = { Text("设置备注") },
            text = { OutlinedTextField(remarkDraft, { remarkDraft = it.take(60) }, label = { Text("备注名称") }, singleLine = true) },
            confirmButton = {
                Button(onClick = {
                    scope.launch {
                        runCatching {
                            remark = api.setMessageRemark(userId, remarkDraft.trim())
                            actionMessage = "备注已保存"
                        }.onFailure { actionMessage = it.message }
                        remarkOpen = false
                    }
                }) { Text("保存") }
            },
            dismissButton = { TextButton(onClick = { remarkOpen = false }) { Text("取消") } },
        )
    }

    if (reportOpen) {
        AlertDialog(
            onDismissRequest = { if (!reportBusy) reportOpen = false },
            title = { Text("举报聊天记录") },
            text = {
                Column {
                    Text("将举报当前会话最近 20 条聊天记录，先由 AI 审核，再交给后台处理。")
                    Spacer(Modifier.height(8.dp))
                    OutlinedTextField(reportReason, { reportReason = it.take(1000) }, label = { Text("举报原因") }, minLines = 3)
                }
            },
            confirmButton = {
                Button(
                    enabled = !reportBusy,
                    onClick = {
                        val ids = data?.items.orEmpty().takeLast(20).map { it.id }
                        if (ids.isEmpty()) {
                            actionMessage = "没有可举报的聊天记录"
                            return@Button
                        }
                        reportBusy = true
                        scope.launch {
                            runCatching { actionMessage = api.reportMessages(userId, ids, reportReason.trim()) }
                                .onFailure { actionMessage = it.message }
                            reportBusy = false
                            reportOpen = false
                        }
                    },
                ) { Text(if (reportBusy) "提交中…" else "提交举报") }
            },
            dismissButton = { TextButton(onClick = { reportOpen = false }, enabled = !reportBusy) { Text("取消") } },
        )
    }
}

@Composable
private fun ChatSettingItem(title: String, checked: Boolean, onChange: (Boolean) -> Unit) {
    DropdownMenuItem(
        text = { Text(title) },
        trailingIcon = {
            if (checked) Icon(Icons.Outlined.Check, contentDescription = "已开启")
        },
        onClick = { onChange(!checked) },
    )
}

@Composable
private fun MessageBubble(
    message: MessageItem,
    mine: Boolean,
    avatarUrl: String,
    username: String,
    showAvatar: Boolean,
    showTime: Boolean,
) {
    Row(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = if (mine) Arrangement.End else Arrangement.Start,
        verticalAlignment = Alignment.Bottom,
    ) {
        if (!mine && showAvatar) {
            LxlovoAvatar(
                User(username = username, avatarUrl = avatarUrl),
                30,
                Modifier.padding(bottom = 14.dp),
            )
            Spacer(Modifier.width(7.dp))
        }
        Column(horizontalAlignment = if (mine) Alignment.End else Alignment.Start) {
            if (showTime) {
                Text(
                    formatTime(message.createdAt),
                    style = MaterialTheme.typography.labelSmall,
                    color = MaterialTheme.colorScheme.outline,
                    modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp),
                )
            }
            Surface(
                shape = RoundedCornerShape(
                    topStart = 20.dp,
                    topEnd = 20.dp,
                    bottomStart = if (mine) 20.dp else 6.dp,
                    bottomEnd = if (mine) 6.dp else 20.dp,
                ),
                color = if (mine) {
                    MaterialTheme.colorScheme.primaryContainer
                } else {
                    MaterialTheme.colorScheme.surfaceContainerHigh
                },
                modifier = Modifier.widthIn(max = 288.dp),
            ) {
                val textColor = if (mine) MaterialTheme.colorScheme.onPrimaryContainer else MaterialTheme.colorScheme.onSurface
                when (message.type) {
                    "image" -> AsyncImage(
                        model = message.media,
                        contentDescription = "图片",
                        modifier = Modifier.widthIn(max = 240.dp).padding(4.dp),
                    )
                    "voice" -> Row(
                        modifier = Modifier.padding(horizontal = 12.dp, vertical = 8.dp),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        var playing by remember { mutableStateOf(false) }
                        var player by remember { mutableStateOf<android.media.MediaPlayer?>(null) }
                        IconButton(onClick = {
                            if (playing) { player?.release(); player = null; playing = false }
                            else {
                                runCatching {
                                    val p = android.media.MediaPlayer()
                                    p.setDataSource(message.media)
                                    p.prepare()
                                    p.start()
                                    p.setOnCompletionListener { playing = false }
                                    player = p
                                    playing = true
                                }
                            }
                        }) { Icon(Icons.Outlined.PlayArrow, contentDescription = "播放语音") }
                        Text(if (playing) "播放中…" else "语音 ${message.duration.coerceAtMost(60)} 秒", color = textColor)
                    }
                    "call" -> Text("发起通话：${message.content}", modifier = Modifier.padding(horizontal = 14.dp, vertical = 10.dp), color = textColor)
                    else -> Text(message.content, modifier = Modifier.padding(horizontal = 14.dp, vertical = 10.dp), style = MaterialTheme.typography.bodyMedium, color = textColor)
                }
            }
        }
        if (mine && showAvatar) {
            Spacer(Modifier.width(7.dp))
            LxlovoAvatar(
                User(username = username, avatarUrl = avatarUrl),
                30,
                Modifier.padding(bottom = 6.dp),
            )
        }
    }
}
