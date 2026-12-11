package com.bbs.lxlovo.top.ui

import android.graphics.Color
import android.graphics.drawable.Drawable
import android.text.Spanned
import android.text.style.BackgroundColorSpan
import android.text.style.ForegroundColorSpan
import android.text.style.ImageSpan
import android.text.style.RelativeSizeSpan
import android.text.style.StrikethroughSpan
import android.text.style.StyleSpan
import android.text.style.UnderlineSpan
import android.text.style.URLSpan
import android.view.Gravity
import android.view.inputmethod.EditorInfo
import android.widget.EditText
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.toArgb
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.unit.dp
import androidx.compose.ui.viewinterop.AndroidView
import androidx.core.text.HtmlCompat
import coil.imageLoader
import coil.request.ImageRequest
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext

@Composable
fun RichTextEditor(
    initialHtml: String,
    onReady: (EditText) -> Unit,
    modifier: Modifier = Modifier,
) {
    val context = LocalContext.current
    val editor = remember {
        EditText(context).apply {
            gravity = Gravity.TOP or Gravity.START
            inputType = android.text.InputType.TYPE_CLASS_TEXT or
                android.text.InputType.TYPE_TEXT_FLAG_MULTI_LINE or
                android.text.InputType.TYPE_TEXT_FLAG_CAP_SENTENCES
            imeOptions = EditorInfo.IME_FLAG_NO_EXTRACT_UI
            setTextSize(android.util.TypedValue.COMPLEX_UNIT_SP, 16f)
            setPadding(28, 20, 28, 20)
            setBackgroundColor(Color.TRANSPARENT)
            hint = "用文字记录你的想法…"
            isVerticalScrollBarEnabled = true
        }
    }
    var loaded by remember { mutableStateOf("") }
    LaunchedEffect(initialHtml) {
        if (initialHtml != loaded) {
            editor.setText(
                if (initialHtml.isBlank()) "" else HtmlCompat.fromHtml(
                    initialHtml,
                    HtmlCompat.FROM_HTML_MODE_COMPACT,
                )
            )
            editor.setSelection(editor.text.length)
            loaded = initialHtml
        }
    }
    LaunchedEffect(editor) {
        onReady(editor)
    }
    val editorTextColor = MaterialTheme.colorScheme.onSurface.toArgb()
    val editorHintColor = MaterialTheme.colorScheme.onSurfaceVariant.copy(alpha = 0.7f).toArgb()
    AndroidView(
        factory = { editor },
        modifier = modifier.fillMaxSize(),
        update = {
            it.setTextColor(editorTextColor)
            it.setHintTextColor(editorHintColor)
        },
    )
}

@Composable
fun RichTextToolbar(
    editor: EditText?,
    onPickCover: () -> Unit,
) {
    var linkOpen by remember { mutableStateOf(false) }
    var imageOpen by remember { mutableStateOf(false) }
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val primaryColor = MaterialTheme.colorScheme.primary.toArgb()
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .horizontalScroll(rememberScrollState())
            .padding(vertical = 2.dp),
        horizontalArrangement = Arrangement.spacedBy(2.dp),
    ) {
        ToolButton("B", bold = true) { applyStyle(editor, StyleSpan(android.graphics.Typeface.BOLD)) }
        ToolButton("I", italic = true) { applyStyle(editor, StyleSpan(android.graphics.Typeface.ITALIC)) }
        ToolButton("U") { applyStyle(editor, UnderlineSpan()) }
        ToolButton("S") { applyStyle(editor, StrikethroughSpan()) }
        ToolButton("H") { applyHeading(editor) }
        ToolButton("引") { prefixLine(editor, "> ") }
        ToolButton("列") { prefixLine(editor, "• ") }
        ToolButton("链") { linkOpen = true }
        ToolButton("图") { imageOpen = true }
        ToolButton("色") { applyStyle(editor, ForegroundColorSpan(primaryColor)) }
        ToolButton("标记") { applyStyle(editor, BackgroundColorSpan(0x33FFD54F)) }
        ToolButton("封面") { onPickCover() }
    }
    if (linkOpen) {
        LinkDialog(
            onDismiss = { linkOpen = false },
            onConfirm = { url ->
                applyStyle(editor, URLSpan(url), placeholder = "链接文字")
                linkOpen = false
            },
        )
    }
    if (imageOpen) {
        ImageDialog(
            onDismiss = { imageOpen = false },
            onConfirm = { rawUrl ->
                imageOpen = false
                val url = normalizeImageUrl(rawUrl) ?: return@ImageDialog
                scope.launch {
                    val request = ImageRequest.Builder(context)
                        .data(url)
                        .allowHardware(false)
                        .build()
                    val drawable = runCatching {
                        context.imageLoader.execute(request).drawable
                    }.getOrNull() ?: context.getDrawable(android.R.drawable.ic_menu_gallery)
                    withContext(Dispatchers.Main) {
                        insertImage(editor, url, drawable)
                    }
                }
            },
        )
    }
}

@Composable
private fun ToolButton(label: String, bold: Boolean = false, italic: Boolean = false, onClick: () -> Unit) {
    TextButton(
        onClick = onClick,
        shape = RoundedCornerShape(10.dp),
        contentPadding = androidx.compose.foundation.layout.PaddingValues(horizontal = 10.dp, vertical = 4.dp),
    ) {
        Text(
            label,
            style = MaterialTheme.typography.labelLarge,
            fontWeight = if (bold) androidx.compose.ui.text.font.FontWeight.Bold else androidx.compose.ui.text.font.FontWeight.Medium,
            fontStyle = if (italic) androidx.compose.ui.text.font.FontStyle.Italic else androidx.compose.ui.text.font.FontStyle.Normal,
        )
    }
}

@Composable
private fun LinkDialog(onDismiss: () -> Unit, onConfirm: (String) -> Unit) {
    var url by remember { mutableStateOf("https://") }
    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("插入链接") },
        text = {
            OutlinedTextField(
                value = url,
                onValueChange = { url = it },
                label = { Text("链接地址") },
                singleLine = true,
                modifier = Modifier.fillMaxWidth(),
            )
        },
        confirmButton = {
            TextButton(onClick = { onConfirm(url.trim()) }) { Text("插入") }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("取消") }
        },
    )
}

@Composable
private fun ImageDialog(onDismiss: () -> Unit, onConfirm: (String) -> Unit) {
    var url by remember { mutableStateOf("https://") }
    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("插入图片") },
        text = {
            OutlinedTextField(
                value = url,
                onValueChange = { url = it },
                label = { Text("图片地址") },
                placeholder = { Text("https://example.com/image.jpg") },
                singleLine = true,
                modifier = Modifier.fillMaxWidth(),
            )
        },
        confirmButton = {
            TextButton(onClick = { onConfirm(url.trim()) }) { Text("插入") }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("取消") }
        },
    )
}

private fun normalizeImageUrl(raw: String): String? {
    var url = raw.trim()
    if (url.isEmpty()) return null
    if (url.startsWith("//")) url = "https:$url"
    if (url.startsWith("http://")) url = "https://" + url.removePrefix("http://")
    if (url.startsWith("https://")) return url
    if (url.startsWith("/")) return com.bbs.lxlovo.top.BuildConfig.SITE_URL.trimEnd('/') + url
    if (url.startsWith("uploads/") || url.startsWith("assets/")) {
        return com.bbs.lxlovo.top.BuildConfig.SITE_URL.trimEnd('/') + "/" + url
    }
    if (Regex("""^[\w.-]+\.[a-z]{2,}(?::\d+)?/""", RegexOption.IGNORE_CASE).containsMatchIn(url)) {
        return "https://$url"
    }
    return null
}

fun insertImage(editor: EditText?, url: String, source: Drawable?) {
    editor ?: return
    val drawable = source ?: android.graphics.drawable.ColorDrawable(Color.LTGRAY)
    val intrinsicWidth = drawable.intrinsicWidth.takeIf { it > 0 } ?: 640
    val intrinsicHeight = drawable.intrinsicHeight.takeIf { it > 0 } ?: 360
    val scale = minOf(1f, 720f / intrinsicWidth)
    drawable.setBounds(0, 0, (intrinsicWidth * scale).toInt(), (intrinsicHeight * scale).toInt().coerceAtLeast(1))
    val start = editor.selectionStart.coerceAtLeast(0)
    val marker = "\uFFFC"
    editor.text.insert(start, marker)
    editor.text.setSpan(
        ImageSpan(drawable, url, ImageSpan.ALIGN_BOTTOM),
        start,
        start + marker.length,
        Spanned.SPAN_EXCLUSIVE_EXCLUSIVE,
    )
    editor.setSelection(start + marker.length)
}

fun editorHtml(editor: EditText): String {
    val html = HtmlCompat.toHtml(editor.text, HtmlCompat.TO_HTML_PARAGRAPH_LINES_CONSECUTIVE)
    if (html.contains("<img", ignoreCase = true)) return html
    val images = editor.text.getSpans(0, editor.text.length, ImageSpan::class.java)
        .sortedBy { editor.text.getSpanStart(it) }
    var result = html
    for (span in images) {
        val src = span.source ?: continue
        val safe = src.replace("&", "&amp;").replace("\"", "&quot;").replace("<", "&lt;").replace(">", "&gt;")
        result = result.replaceFirst("\uFFFC", "<img src=\"$safe\" alt=\"图片\">")
    }
    return result
}

private fun applyStyle(editor: EditText?, span: Any, placeholder: String = "文字") {
    editor ?: return
    editor.requestFocus()
    var start = editor.selectionStart
    var end = editor.selectionEnd
    if (start < 0 || end < 0) return
    if (start == end) {
        editor.text.insert(start, placeholder)
        end = start + placeholder.length
        editor.setSelection(start, end)
    }
    editor.text.setSpan(span, start, end, Spanned.SPAN_EXCLUSIVE_EXCLUSIVE)
    editor.setSelection(end)
}

private fun applyHeading(editor: EditText?) {
    editor ?: return
    editor.requestFocus()
    val start = editor.selectionStart.coerceAtLeast(0)
    val end = editor.selectionEnd.coerceAtLeast(start)
    if (start == end) return
    editor.text.setSpan(
        RelativeSizeSpan(1.5f),
        start,
        end,
        Spanned.SPAN_EXCLUSIVE_EXCLUSIVE,
    )
    editor.text.setSpan(
        StyleSpan(android.graphics.Typeface.BOLD),
        start,
        end,
        Spanned.SPAN_EXCLUSIVE_EXCLUSIVE,
    )
}

private fun prefixLine(editor: EditText?, prefix: String) {
    editor ?: return
    editor.requestFocus()
    val text = editor.text
    var start = editor.selectionStart.coerceAtLeast(0)
    while (start > 0 && text[start - 1] != '\n') start--
    text.insert(start, prefix)
    editor.setSelection(start + prefix.length)
}
