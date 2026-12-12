package com.bbs.lxlovo.top.ui.screens

import android.widget.EditText
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.ArrowBack
import androidx.compose.material.icons.outlined.Close
import androidx.compose.material.icons.outlined.Image
import androidx.compose.material.icons.outlined.Send
import androidx.compose.material.icons.outlined.Spellcheck
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.foundation.ExperimentalFoundationApi
import androidx.compose.foundation.relocation.BringIntoViewRequester
import androidx.compose.foundation.relocation.bringIntoViewRequester
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.painter.ColorPainter
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import coil.compose.AsyncImage
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.Board
import com.bbs.lxlovo.top.ui.Md3eCard
import com.bbs.lxlovo.top.ui.RichTextEditor
import com.bbs.lxlovo.top.ui.RichTextToolbar
import com.bbs.lxlovo.top.ui.editorHtml
import com.bbs.lxlovo.top.ui.insertImage
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class, ExperimentalFoundationApi::class)
@Composable
fun ComposePostScreen(
    api: ApiClient,
    editingId: Int? = null,
    onBack: () -> Unit,
    onCreated: (Int) -> Unit,
) {
    val scope = rememberCoroutineScope()
    val editorBringIntoView = remember { BringIntoViewRequester() }
    val contentScroll = rememberScrollState()
    var boards by remember { mutableStateOf<List<Board>>(emptyList()) }
    var boardId by remember { mutableStateOf(0) }
    var title by remember { mutableStateOf("") }
    var initialHtml by remember { mutableStateOf("") }
    var editor by remember { mutableStateOf<EditText?>(null) }
    var coverUrl by remember { mutableStateOf("") }
    var uploadingCover by remember { mutableStateOf(false) }
    var uploadingImage by remember { mutableStateOf(false) }
    var uploadProgress by remember { mutableStateOf("") }
    var coverPercent by remember { mutableStateOf(0) }
    var imagePercent by remember { mutableStateOf(0) }
    var loadingBoards by remember { mutableStateOf(true) }
    var posting by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    val coverPicker = rememberLauncherForActivityResult(ActivityResultContracts.GetContent()) { uri ->
        if (uri != null && !uploadingCover) {
            uploadingCover = true
            scope.launch {
                try {
                    coverUrl = api.uploadPostImage(uri)
                } catch (exception: Exception) {
                    error = exception.message ?: "封面上传失败。"
                } finally {
                    uploadingCover = false
                }
            }
        }
    }
    val imagePicker = rememberLauncherForActivityResult(ActivityResultContracts.GetMultipleContents()) { uris ->
        if (uris.isNotEmpty() && !uploadingImage) {
            uploadingImage = true
            uploadProgress = "0/${uris.size}"
            scope.launch {
                try {
                    uris.forEachIndexed { index, uri ->
                        uploadProgress = "${index}/${uris.size}"
                        val url = api.uploadPostImage(uri)
                        insertImage(editor, url, null)
                        uploadProgress = "${index + 1}/${uris.size}"
                    }
                } catch (exception: Exception) {
                    error = exception.message ?: "图片上传失败。"
                } finally {
                    uploadingImage = false
                    uploadProgress = ""
                }
            }
        }
    }

    LaunchedEffect(editingId) {
        try {
            boards = api.boards()
            boardId = boards.firstOrNull()?.id ?: 0
            if (editingId != null) {
                val post = api.post(editingId)
                title = post.title
                initialHtml = post.contentHtml.ifBlank { "<p>${post.excerpt}</p>" }
                boardId = post.boardId
                coverUrl = post.coverUrl
            }
        } catch (exception: Exception) {
            error = exception.message ?: "内容加载失败。"
        } finally {
            loadingBoards = false
        }
    }

    fun publish() {
        if (posting) return
        error = null
        if (boardId <= 0) {
            error = "请选择板块。"
            return
        }
        if (title.trim().length < 2) {
            error = "标题至少需要 2 个字符。"
            return
        }
        val plain = editor?.text?.toString()?.trim().orEmpty()
        if (plain.isEmpty()) {
            error = "正文不能为空。"
            return
        }
        val html = editor?.let { editorHtml(it) }.orEmpty()
        posting = true
        scope.launch {
            try {
                val id = if (editingId != null) {
                    api.updatePost(editingId, title.trim(), boardId, plain, html, coverUrl)
                    editingId
                } else {
                    api.createPost(title.trim(), boardId, plain, html, coverUrl)
                }
                onCreated(id)
            } catch (exception: Exception) {
                error = exception.message ?: if (editingId != null) "保存失败。" else "发布失败。"
            } finally {
                posting = false
            }
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text(if (editingId != null) "编辑文章" else "发布文章") },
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
        bottomBar = {
            Surface(tonalElevation = 3.dp, color = MaterialTheme.colorScheme.surfaceContainer) {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .navigationBarsPadding()
                        .imePadding()
                        .padding(horizontal = 16.dp, vertical = 10.dp),
                ) {
                    if (error != null) {
                        Surface(
                            color = MaterialTheme.colorScheme.errorContainer,
                            shape = RoundedCornerShape(14.dp),
                            modifier = Modifier.fillMaxWidth(),
                        ) {
                            Text(
                                error!!,
                                modifier = Modifier.padding(horizontal = 12.dp, vertical = 8.dp),
                                color = MaterialTheme.colorScheme.onErrorContainer,
                                style = MaterialTheme.typography.bodySmall,
                            )
                        }
                        Spacer(Modifier.height(8.dp))
                    }
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Icon(
                            Icons.Outlined.Spellcheck,
                            contentDescription = null,
                            modifier = Modifier.size(16.dp),
                            tint = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                        Spacer(Modifier.width(6.dp))
                        Text(
                            if (editingId != null) "保存后将重新进入审核" else "发布前会经过 AI 内容审核",
                            modifier = Modifier.weight(1f),
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                        Spacer(Modifier.width(10.dp))
                        Button(
                            onClick = ::publish,
                            enabled = !posting && !loadingBoards,
                            shape = RoundedCornerShape(16.dp),
                        ) {
                            if (posting) {
                                CircularProgressIndicator(
                                    Modifier.size(16.dp),
                                    strokeWidth = 2.dp,
                                    color = MaterialTheme.colorScheme.onPrimary,
                                )
                                Spacer(Modifier.width(6.dp))
                            } else {
                                Icon(
                                    Icons.Outlined.Send,
                                    contentDescription = null,
                                    modifier = Modifier.size(17.dp),
                                )
                                Spacer(Modifier.width(6.dp))
                            }
                            Text(if (editingId != null) "保存" else "发布")
                        }
                    }
                }
            }
        },
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(contentScroll)
                .padding(horizontal = 16.dp, vertical = 12.dp),
            verticalArrangement = Arrangement.spacedBy(14.dp),
        ) {
            // 板块选择
            Md3eCard {
                Text(
                    "发布到板块",
                    style = MaterialTheme.typography.titleSmall,
                    fontWeight = FontWeight.Bold,
                )
                Spacer(Modifier.height(8.dp))
                if (loadingBoards) {
                    CircularProgressIndicator(Modifier.size(20.dp), strokeWidth = 2.dp)
                } else {
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        items(boards, key = { it.id }) { board ->
                            FilterChip(
                                selected = boardId == board.id,
                                onClick = { boardId = board.id },
                                label = { Text(board.name) },
                            )
                        }
                    }
                }
            }

            // 标题
            Md3eCard {
                Text(
                    "标题",
                    style = MaterialTheme.typography.titleSmall,
                    fontWeight = FontWeight.Bold,
                )
                Spacer(Modifier.height(8.dp))
                OutlinedTextField(
                    value = title,
                    onValueChange = { title = it.take(120) },
                    placeholder = { Text("一个清晰、具体的标题") },
                    singleLine = true,
                    shape = RoundedCornerShape(18.dp),
                    modifier = Modifier.fillMaxWidth(),
                    colors = OutlinedTextFieldDefaults.colors(
                        focusedContainerColor = MaterialTheme.colorScheme.surfaceContainerHigh,
                        unfocusedContainerColor = MaterialTheme.colorScheme.surfaceContainerHigh,
                        focusedBorderColor = MaterialTheme.colorScheme.primary,
                        unfocusedBorderColor = MaterialTheme.colorScheme.outlineVariant,
                    ),
                )
                Spacer(Modifier.height(6.dp))
                Text(
                    "${title.length}/120",
                    modifier = Modifier.fillMaxWidth(),
                    style = MaterialTheme.typography.labelSmall,
                    color = MaterialTheme.colorScheme.outline,
                    textAlign = androidx.compose.ui.text.style.TextAlign.End,
                )
            }

            // 封面
            Md3eCard {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(
                        Icons.Outlined.Image,
                        contentDescription = null,
                        modifier = Modifier.size(18.dp),
                        tint = MaterialTheme.colorScheme.primary,
                    )
                    Spacer(Modifier.width(8.dp))
                    Text(
                        "封面图（可选）",
                        modifier = Modifier.weight(1f),
                        style = MaterialTheme.typography.titleSmall,
                        fontWeight = FontWeight.Bold,
                    )
                    TextButton(
                        onClick = { coverPicker.launch("image/*") },
                        enabled = !uploadingCover,
                    ) {
                        if (uploadingCover) {
                            CircularProgressIndicator(Modifier.size(16.dp), strokeWidth = 2.dp)
                        } else {
                            Text(if (coverUrl.isBlank()) "添加" else "更换")
                        }
                    }
                    if (coverUrl.isNotBlank()) {
                        IconButton(onClick = { coverUrl = "" }, enabled = !uploadingCover) {
                            Icon(
                                Icons.Outlined.Close,
                                contentDescription = "移除封面",
                                modifier = Modifier.size(18.dp),
                            )
                        }
                    }
                }
                if (coverUrl.isNotBlank()) {
                    Spacer(Modifier.height(8.dp))
                    AsyncImage(
                        model = coverUrl,
                        contentDescription = "封面",
                        modifier = Modifier
                            .fillMaxWidth()
                            .height(150.dp)
                            .clip(RoundedCornerShape(18.dp)),
                        contentScale = ContentScale.Crop,
                        placeholder = ColorPainter(MaterialTheme.colorScheme.surfaceVariant),
                        error = ColorPainter(MaterialTheme.colorScheme.surfaceVariant),
                    )
                }
            }

            // 正文
            Md3eCard {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(
                        "正文",
                        modifier = Modifier.weight(1f),
                        style = MaterialTheme.typography.titleSmall,
                        fontWeight = FontWeight.Bold,
                    )
                    Text(
                        "支持富文本与插图",
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.outline,
                    )
                }
                Spacer(Modifier.height(6.dp))
                RichTextToolbar(
                    editor = editor,
                    onPickCover = { coverPicker.launch("image/*") },
                )
                Spacer(Modifier.height(6.dp))
                Surface(
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(320.dp)
                        .bringIntoViewRequester(editorBringIntoView),
                    shape = RoundedCornerShape(18.dp),
                    color = MaterialTheme.colorScheme.surfaceContainerHigh,
                ) {
                    RichTextEditor(
                        initialHtml = initialHtml,
                        onReady = { edit ->
                            editor = edit
                            edit.setOnFocusChangeListener { _, hasFocus ->
                                if (hasFocus) {
                                    scope.launch {
                                        delay(220)
                                        runCatching { contentScroll.animateScrollTo(contentScroll.maxValue) }
                                        runCatching { editorBringIntoView.bringIntoView() }
                                    }
                                }
                            }
                        },
                        modifier = Modifier.fillMaxSize(),
                    )
                }
                Spacer(Modifier.height(8.dp))
                Button(
                    onClick = { imagePicker.launch("image/*") },
                    enabled = !uploadingImage,
                    modifier = Modifier.fillMaxWidth(),
                ) {
                    if (uploadingImage) {
                        CircularProgressIndicator(
                            progress = { imagePercent / 100f },
                            modifier = Modifier.size(20.dp),
                            strokeWidth = 2.5.dp,
                        )
                        Spacer(Modifier.width(8.dp))
                        Text("上传中 $imagePercent% · $uploadProgress")
                    } else {
                        Text("上传正文图片（可多选）")
                    }
                }
                Spacer(Modifier.height(8.dp))
                Text(
                    "支持加粗、斜体、下划线、删除线、标题、引用、列表、链接、图片、颜色与封面图",
                    style = MaterialTheme.typography.labelSmall,
                    color = MaterialTheme.colorScheme.outline,
                )
            }
        }
    }
}
