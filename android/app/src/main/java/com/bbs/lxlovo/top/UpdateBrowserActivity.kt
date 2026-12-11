package com.bbs.lxlovo.top

import android.app.DownloadManager
import android.content.ClipData
import android.content.ClipboardManager
import android.net.Uri
import android.os.Bundle
import android.os.Environment
import android.webkit.CookieManager
import android.webkit.URLUtil
import android.webkit.WebChromeClient
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.Toast
import androidx.activity.ComponentActivity
import androidx.activity.compose.BackHandler
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Close
import androidx.compose.material.icons.outlined.Computer
import androidx.compose.material.icons.outlined.ContentCopy
import androidx.compose.material.icons.outlined.MoreVert
import androidx.compose.material.icons.outlined.OpenInNew
import androidx.compose.material.icons.outlined.Refresh
import androidx.compose.material.icons.outlined.Smartphone
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.viewinterop.AndroidView
import com.bbs.lxlovo.top.ui.LxlovoTheme
import com.bbs.lxlovo.top.util.openUrl

class UpdateBrowserActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        val url = intent.getStringExtra(EXTRA_URL).orEmpty()
        if (url.isBlank()) {
            finish()
            return
        }
        setContent {
            LxlovoTheme {
                BrowserScreen(url)
            }
        }
    }

    companion object {
        const val EXTRA_URL = "extra_url"
    }
}

private const val DESKTOP_USER_AGENT =
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 " +
        "(KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36"

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun BrowserScreen(url: String) {
    val context = LocalContext.current
    var progress by remember { mutableIntStateOf(0) }
    var title by remember { mutableStateOf("内置浏览器") }
    var menuOpen by remember { mutableStateOf(false) }
    var desktopMode by remember { mutableStateOf(false) }
    val mobileUserAgent = remember {
        "${WebSettings.getDefaultUserAgent(context)} lxlovoApp/${BuildConfig.VERSION_NAME}"
    }
    val webView = remember {
        WebView(context).apply {
            setBackgroundColor(android.graphics.Color.TRANSPARENT)
            settings.apply {
                javaScriptEnabled = true
                domStorageEnabled = true
                databaseEnabled = true
                // 按手机屏幕宽度自适应，同时保留双指缩放，避免页面过大或过小。
                loadWithOverviewMode = true
                useWideViewPort = true
                builtInZoomControls = true
                displayZoomControls = false
                setSupportZoom(true)
                textZoom = 100
                mediaPlaybackRequiresUserGesture = false
                mixedContentMode = WebSettings.MIXED_CONTENT_COMPATIBILITY_MODE
                cacheMode = WebSettings.LOAD_DEFAULT
                userAgentString = mobileUserAgent
            }
            CookieManager.getInstance().apply { setAcceptCookie(true) }
            CookieManager.getInstance().setAcceptThirdPartyCookies(this, true)
            webViewClient = object : WebViewClient() {
                override fun onPageFinished(view: WebView?, finishedUrl: String?) {
                    super.onPageFinished(view, finishedUrl)
                    progress = 100
                    view?.evaluateJavascript(
                        "(function(){var d=window.matchMedia('(prefers-color-scheme: dark)').matches;" +
                            "document.documentElement.dataset.theme=d?'dark':'light';" +
                            "document.documentElement.dataset.themeMode=d?'dark':'light';})();",
                        null
                    )
                }
            }
            webChromeClient = object : WebChromeClient() {
                override fun onProgressChanged(view: WebView?, newProgress: Int) {
                    progress = newProgress
                }

                override fun onReceivedTitle(view: WebView?, newTitle: String?) {
                    if (!newTitle.isNullOrBlank()) title = newTitle
                }
            }
            setDownloadListener { downloadUrl, userAgent, contentDisposition, mimeType, _ ->
                try {
                    val fileName = URLUtil.guessFileName(downloadUrl, contentDisposition, mimeType)
                    val request = DownloadManager.Request(Uri.parse(downloadUrl)).apply {
                        setTitle(fileName)
                        setDescription("正在下载 lxlovo 更新文件")
                        setMimeType(mimeType)
                        addRequestHeader("User-Agent", userAgent)
                        setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                        setDestinationInExternalFilesDir(
                            context,
                            Environment.DIRECTORY_DOWNLOADS,
                            fileName
                        )
                        setAllowedOverMetered(true)
                        setAllowedOverRoaming(true)
                    }
                    val manager = context.getSystemService(DownloadManager::class.java)
                    manager.enqueue(request)
                    Toast.makeText(context, "已开始下载：$fileName", Toast.LENGTH_SHORT).show()
                } catch (error: Exception) {
                    openUrl(context, downloadUrl, false)
                }
            }
            loadUrl(url)
        }
    }

    fun currentLink(): String = webView.url?.takeIf { it.isNotBlank() } ?: url

    fun copyLink() {
        try {
            val clipboard = context.getSystemService(ClipboardManager::class.java)
            clipboard?.setPrimaryClip(ClipData.newPlainText("链接", currentLink()))
            Toast.makeText(context, "链接已复制", Toast.LENGTH_SHORT).show()
        } catch (error: Exception) {
            Toast.makeText(context, "复制失败，请稍后重试", Toast.LENGTH_SHORT).show()
        }
    }

    fun applyUserAgent(desktop: Boolean) {
        desktopMode = desktop
        webView.settings.apply {
            userAgentString = if (desktop) DESKTOP_USER_AGENT else mobileUserAgent
            useWideViewPort = desktop
            loadWithOverviewMode = desktop
        }
        webView.reload()
        Toast.makeText(
            context,
            if (desktop) "已切换为电脑端 UA" else "已切换为手机端 UA",
            Toast.LENGTH_SHORT,
        ).show()
    }

    BackHandler {
        if (webView.canGoBack()) webView.goBack() else (context as? ComponentActivity)?.finish()
    }

    DisposableEffect(webView) {
        onDispose {
            webView.stopLoading()
            webView.destroy()
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Text(
                        text = title,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                    )
                },
                navigationIcon = {
                    IconButton(onClick = { (context as? ComponentActivity)?.finish() }) {
                        Icon(Icons.Outlined.Close, contentDescription = "关闭")
                    }
                },
                actions = {
                    androidx.compose.foundation.layout.Box {
                        IconButton(onClick = { menuOpen = true }) {
                            Icon(Icons.Outlined.MoreVert, contentDescription = "扩展")
                        }
                        DropdownMenu(
                            expanded = menuOpen,
                            onDismissRequest = { menuOpen = false },
                        ) {
                            DropdownMenuItem(
                                text = { Text("用系统浏览器打开") },
                                leadingIcon = { Icon(Icons.Outlined.OpenInNew, contentDescription = null) },
                                onClick = {
                                    menuOpen = false
                                    openUrl(context, currentLink(), false)
                                },
                            )
                            DropdownMenuItem(
                                text = { Text("刷新页面") },
                                leadingIcon = { Icon(Icons.Outlined.Refresh, contentDescription = null) },
                                onClick = {
                                    menuOpen = false
                                    webView.reload()
                                },
                            )
                            DropdownMenuItem(
                                text = { Text("复制当前页面链接") },
                                leadingIcon = { Icon(Icons.Outlined.ContentCopy, contentDescription = null) },
                                onClick = {
                                    menuOpen = false
                                    copyLink()
                                },
                            )
                            DropdownMenuItem(
                                text = {
                                    Text(if (desktopMode) "切换为手机端 UA" else "切换为电脑端 UA")
                                },
                                leadingIcon = {
                                    Icon(
                                        if (desktopMode) Icons.Outlined.Smartphone else Icons.Outlined.Computer,
                                        contentDescription = null,
                                    )
                                },
                                onClick = {
                                    menuOpen = false
                                    applyUserAgent(!desktopMode)
                                },
                            )
                        }
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = MaterialTheme.colorScheme.surface.copy(alpha = 0.96f),
                ),
            )
        },
    ) { padding ->
        Column(modifier = Modifier.fillMaxSize().padding(padding)) {
            if (progress in 1..99) {
                LinearProgressIndicator(
                    progress = { progress / 100f },
                    modifier = Modifier.fillMaxWidth(),
                )
            }
            AndroidView(
                factory = { webView },
                modifier = Modifier.fillMaxSize(),
            )
        }
    }
}
