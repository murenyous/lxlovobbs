package com.bbs.lxlovo.top.ui.screens

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.ArrowBack
import androidx.compose.material.icons.outlined.Article
import androidx.compose.material.icons.outlined.Palette
import androidx.compose.material.icons.outlined.ContentCopy
import androidx.compose.material.icons.outlined.Gavel
import androidx.compose.material.icons.outlined.KeyboardArrowRight
import androidx.compose.material.icons.outlined.Language
import androidx.compose.material.icons.outlined.Lock
import androidx.compose.material.icons.outlined.Login
import androidx.compose.material.icons.outlined.Logout
import androidx.compose.material.icons.outlined.Notifications
import androidx.compose.material.icons.outlined.Public
import androidx.compose.material.icons.outlined.Person
import androidx.compose.material.icons.outlined.Notifications
import androidx.compose.material.icons.outlined.Public
import androidx.compose.material.icons.outlined.Refresh
import androidx.compose.material.icons.outlined.Verified
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.ListItem
import androidx.compose.material3.ListItemDefaults
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Switch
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
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.BuildConfig
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.AppPrefs
import com.bbs.lxlovo.top.data.User
import com.bbs.lxlovo.top.ui.LxlovoAvatar
import com.bbs.lxlovo.top.ui.formatChineseDate
import androidx.compose.foundation.Image
import androidx.compose.ui.res.painterResource
import com.bbs.lxlovo.top.R
import com.bbs.lxlovo.top.util.AppIconManager
import com.bbs.lxlovo.top.util.openUrl
import androidx.compose.ui.platform.LocalContext
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun SettingsScreen(
    api: ApiClient,
    prefs: AppPrefs,
    user: User?,
    checking: Boolean,
    snackbarHostState: SnackbarHostState,
    onBack: () -> Unit,
    onLogin: () -> Unit,
    onLogout: () -> Unit,
    onAccount: () -> Unit,
    onVerify: () -> Unit,
    onLegal: () -> Unit,
    onBackgroundNotificationsChanged: (Boolean) -> Unit,
    onNotificationSettings: () -> Unit,
    onSwitchSite: () -> Unit,
    onCheckUpdate: () -> Unit,
    onOpenLog: () -> Unit,
    onUserUpdated: (User) -> Unit,
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var inAppBrowser by remember { mutableStateOf(prefs.useInAppBrowser) }
    var copyShareTitle by remember { mutableStateOf(prefs.copyShareTitle) }
    var backgroundNotifications by remember { mutableStateOf(prefs.backgroundNotifications) }
    var logoutDialog by remember { mutableStateOf(false) }
    var appealOpen by remember { mutableStateOf(false) }
    var iconDialog by remember { mutableStateOf(false) }
    var splashEnabled by remember { mutableStateOf(prefs.splashEnabled) }

    var notifyComment by remember { mutableStateOf(user?.notifyComment ?: true) }
    var notifyMention by remember { mutableStateOf(user?.notifyMention ?: true) }
    var notifyMessage by remember { mutableStateOf(user?.notifyMessage ?: true) }
    var notifySystem by remember { mutableStateOf(user?.notifySystem ?: true) }
    var notifyEmail by remember { mutableStateOf(user?.notifyEmail ?: true) }
    var showBadge by remember { mutableStateOf(user?.showOfficialBadge ?: true) }
    var showFollowing by remember { mutableStateOf(user?.showFollowing ?: true) }
    var showFollowers by remember { mutableStateOf(user?.showFollowers ?: true) }
    var showFavorites by remember { mutableStateOf(user?.showFavorites ?: true) }
    var savingNotifications by remember { mutableStateOf(false) }
    var savingPrivacy by remember { mutableStateOf(false) }

    LaunchedEffect(user) {
        notifyComment = user?.notifyComment ?: true
        notifyMention = user?.notifyMention ?: true
        notifyMessage = user?.notifyMessage ?: true
        notifySystem = user?.notifySystem ?: true
        notifyEmail = user?.notifyEmail ?: true
        showBadge = user?.showOfficialBadge ?: true
        showFollowing = user?.showFollowing ?: true
        showFollowers = user?.showFollowers ?: true
        showFavorites = user?.showFavorites ?: true
    }

    fun savePreferences(notification: Boolean) {
        val current = user ?: return
        val busy = if (notification) savingNotifications else savingPrivacy
        if (busy) return
        if (notification) savingNotifications = true else savingPrivacy = true
        scope.launch {
            try {
                val updated = api.updateProfile(
                    current.bio,
                    showBadge,
                    notifyComment,
                    notifyMention,
                    notifyMessage,
                    notifySystem,
                    notifyEmail,
                    showFollowing,
                    showFollowers,
                    showFavorites,
                )
                onUserUpdated(updated)
                snackbarHostState.showSnackbar(if (notification) "通知设置已保存" else "隐私设置已保存")
            } catch (exception: Exception) {
                snackbarHostState.showSnackbar(exception.message ?: "保存失败")
            } finally {
                if (notification) savingNotifications = false else savingPrivacy = false
            }
        }
    }

    BackHandler(onBack = onBack)

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("设置") },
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
        snackbarHost = { SnackbarHost(snackbarHostState) },
    ) { padding ->
        LazyColumn(
            modifier = Modifier.fillMaxSize().padding(padding),
            contentPadding = PaddingValues(start = 16.dp, end = 16.dp, top = 8.dp, bottom = 28.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            item { SectionTitle("账号") }
            item {
                SettingsCard {
                    if (user == null) {
                        ListItem(
                            headlineContent = { Text("登录 / 注册") },
                            supportingContent = { Text("登录后可发帖、评论、签到和私信") },
                            leadingContent = { Icon(Icons.Outlined.Login, contentDescription = null) },
                            trailingContent = { Icon(Icons.Outlined.KeyboardArrowRight, contentDescription = null) },
                            modifier = Modifier.clickable(onClick = onLogin),
                            colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                        )
                    } else {
                        ListItem(
                            headlineContent = { Text(user.username) },
                            supportingContent = {
                                Text(if (user.email.isNotBlank()) user.email else "Lv.${user.level} ${user.levelName}")
                            },
                            leadingContent = { LxlovoAvatar(user, 40) },
                            trailingContent = {
                                TextButton(onClick = { logoutDialog = true }) { Text("退出登录") }
                            },
                            colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                        )
                        if (user.status == "banned" || user.isMuted) {
                            HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                            ListItem(
                                headlineContent = {
                                    Text(if (user.status == "banned") "账号已被封禁" else "账号已被禁言")
                                },
                                supportingContent = {
                                    Text(
                                        listOfNotNull(
                                            user.banReason.takeIf { it.isNotBlank() },
                                            user.muteReason.takeIf { it.isNotBlank() },
                                            user.bannedUntil?.let { "至 ${formatChineseDate(it)}" },
                                            user.mutedUntil?.let { "至 ${formatChineseDate(it)}" },
                                        ).joinToString(" · ").ifBlank { "你暂时无法正常发言。" }
                                    )
                                },
                                leadingContent = { Icon(Icons.Outlined.Lock, contentDescription = null) },
                                colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                            )
                        }
                        HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                        ListItem(
                            headlineContent = { Text("账号安全") },
                            supportingContent = { Text("头像、邮箱、密码与认证") },
                            leadingContent = { Icon(Icons.Outlined.Person, contentDescription = null) },
                            trailingContent = { Icon(Icons.Outlined.KeyboardArrowRight, contentDescription = null) },
                            modifier = Modifier.clickable(onClick = onAccount),
                            colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                        )
                        HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                        ListItem(
                            headlineContent = { Text("申请解封") },
                            supportingContent = { Text("被封禁或禁言时，提交理由申请恢复") },
                            leadingContent = { Icon(Icons.Outlined.Gavel, contentDescription = null) },
                            trailingContent = { Icon(Icons.Outlined.KeyboardArrowRight, contentDescription = null) },
                            modifier = Modifier.clickable { appealOpen = true },
                            colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                        )
                    }
                }
            }

            item { SectionTitle("通知设置") }
            item {
                SettingsCard {
                    ListItem(
                        headlineContent = { Text("消息提醒设置") },
                        supportingContent = { Text("评论、私信、系统消息、签到提醒与提醒时间") },
                        leadingContent = { Icon(Icons.Outlined.Notifications, contentDescription = null) },
                        trailingContent = { Icon(Icons.Outlined.KeyboardArrowRight, contentDescription = null) },
                        modifier = Modifier.clickable(onClick = onNotificationSettings),
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    ListItem(
                        headlineContent = { Text("后台消息提醒") },
                        supportingContent = { Text("App 在后台时接收新消息提醒") },
                        trailingContent = {
                            Switch(checked = backgroundNotifications, onCheckedChange = {
                                backgroundNotifications = it
                                onBackgroundNotificationsChanged(it)
                            })
                        },
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                }
            }

            item { SectionTitle("隐私设置") }
            item {
                SettingsCard {
                    ListItem(
                        headlineContent = { Text("公开我的关注列表") },
                        supportingContent = { Text("关闭后其他用户无法查看你关注了谁") },
                        trailingContent = {
                            Switch(checked = showFollowing, onCheckedChange = { showFollowing = it })
                        },
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                    ListItem(
                        headlineContent = { Text("公开我的粉丝列表") },
                        supportingContent = { Text("关闭后其他用户无法查看你的粉丝") },
                        trailingContent = {
                            Switch(checked = showFollowers, onCheckedChange = { showFollowers = it })
                        },
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                    ListItem(
                        headlineContent = { Text("公开我的收藏列表") },
                        supportingContent = { Text("关闭后其他用户无法查看你的收藏") },
                        trailingContent = {
                            Switch(checked = showFavorites, onCheckedChange = { showFavorites = it })
                        },
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                    Row(
                        modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 10.dp),
                        horizontalArrangement = Arrangement.End,
                    ) {
                        Button(
                            onClick = { savePreferences(notification = false) },
                            enabled = !savingPrivacy && user != null,
                        ) {
                            if (savingPrivacy) {
                                CircularProgressIndicator(
                                    Modifier.size(16.dp),
                                    strokeWidth = 2.dp,
                                    color = MaterialTheme.colorScheme.onPrimary,
                                )
                            } else {
                                Text("保存隐私设置")
                            }
                        }
                    }
                }
            }

            item { SectionTitle("认证") }
            item {
                SettingsCard {
                    ListItem(
                        headlineContent = { Text("认证中心") },
                        supportingContent = {
                            Text(
                                if (user == null || user.badges.isEmpty()) "申请用户认证 / 赞助认证"
                                else "已获得 ${user.badges.size} 个认证"
                            )
                        },
                        leadingContent = { Icon(Icons.Outlined.Verified, contentDescription = null) },
                        trailingContent = { Icon(Icons.Outlined.KeyboardArrowRight, contentDescription = null) },
                        modifier = Modifier.clickable(onClick = onVerify),
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                }
            }

            item { SectionTitle("外观") }
            item {
                SettingsCard {
                    ListItem(
                        headlineContent = { Text("软件图标") },
                        supportingContent = { Text(if (prefs.appIconStyle == "alt") "当前：紫色图标" else "当前：默认图标") },
                        leadingContent = { Icon(Icons.Outlined.Verified, contentDescription = null) },
                        trailingContent = { Icon(Icons.Outlined.KeyboardArrowRight, contentDescription = null) },
                        modifier = Modifier.clickable { iconDialog = true },
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    ListItem(
                        headlineContent = { Text("显示启动图") },
                        supportingContent = { Text("关闭后启动 App 直接进入首页。") },
                        leadingContent = { Icon(Icons.Outlined.Refresh, contentDescription = null) },
                        trailingContent = {
                            Switch(checked = splashEnabled, onCheckedChange = {
                                splashEnabled = it
                                prefs.splashEnabled = it
                            })
                        },
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                }
            }

            item { SectionTitle("浏览") }
            item {
                SettingsCard {
                    ListItem(
                        headlineContent = { Text("使用内置浏览器") },
                        supportingContent = {
                            Text("站外链接和更新页面优先在 App 内打开；关闭后使用系统浏览器。")
                        },
                        leadingContent = { Icon(Icons.Outlined.Language, contentDescription = null) },
                        trailingContent = {
                            Switch(
                                checked = inAppBrowser,
                                onCheckedChange = {
                                    inAppBrowser = it
                                    prefs.useInAppBrowser = it
                                },
                            )
                        },
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    ListItem(
                        headlineContent = { Text("复制时包含标题") },
                        supportingContent = { Text("复制分享链接时一并复制文章标题；关闭后只复制链接。") },
                        leadingContent = { Icon(Icons.Outlined.ContentCopy, contentDescription = null) },
                        trailingContent = {
                            Switch(
                                checked = copyShareTitle,
                                onCheckedChange = {
                                    copyShareTitle = it
                                    prefs.copyShareTitle = it
                                },
                            )
                        },
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    ListItem(
                        headlineContent = { Text("后台消息提醒") },
                        supportingContent = {
                            Text("App 在后台时，接收私信、回复和提及并以提示音提醒。")
                        },
                        leadingContent = { Icon(Icons.Outlined.Notifications, contentDescription = null) },
                        trailingContent = {
                            Switch(
                                checked = backgroundNotifications,
                                onCheckedChange = {
                                    backgroundNotifications = it
                                    onBackgroundNotificationsChanged(it)
                                },
                            )
                        },
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                }
            }

            item { SectionTitle("更新") }
            item {
                SettingsCard {
                    ListItem(
                        headlineContent = { Text("检查更新") },
                        supportingContent = { Text("当前版本 ${BuildConfig.VERSION_NAME}") },
                        leadingContent = { Icon(Icons.Outlined.Refresh, contentDescription = null) },
                        trailingContent = {
                            if (checking) {
                                CircularProgressIndicator(Modifier.size(20.dp), strokeWidth = 2.dp)
                            } else {
                                Icon(Icons.Outlined.KeyboardArrowRight, contentDescription = null)
                            }
                        },
                        modifier = Modifier.clickable(enabled = !checking, onClick = onCheckUpdate),
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    ListItem(
                        headlineContent = { Text("更新日志") },
                        supportingContent = { Text("查看全部版本与累计更新内容") },
                        leadingContent = { Icon(Icons.Outlined.Article, contentDescription = null) },
                        trailingContent = { Icon(Icons.Outlined.KeyboardArrowRight, contentDescription = null) },
                        modifier = Modifier.clickable(onClick = onOpenLog),
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                }
            }

            item { SectionTitle("关于") }
            item {
                SettingsCard {
                    ListItem(
                        headlineContent = { Text("隐私条款") },
                        supportingContent = { Text("隐私政策、用户协议与免责声明") },
                        leadingContent = { Icon(Icons.Outlined.Lock, contentDescription = null) },
                        trailingContent = { Icon(Icons.Outlined.KeyboardArrowRight, contentDescription = null) },
                        modifier = Modifier.clickable(onClick = onLegal),
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    ListItem(
                        headlineContent = { Text("访问官网") },
                        supportingContent = { Text(BuildConfig.SITE_URL) },
                        leadingContent = { Icon(Icons.Outlined.Language, contentDescription = null) },
                        trailingContent = { Icon(Icons.Outlined.KeyboardArrowRight, contentDescription = null) },
                        modifier = Modifier.clickable {
                            openUrl(context, BuildConfig.SITE_URL, inAppBrowser)
                        },
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                    ListItem(
                        headlineContent = { Text("版本") },
                        trailingContent = { Text(BuildConfig.VERSION_NAME) },
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                }
            }

            item { SectionTitle("对接源") }
            item {
                SettingsCard {
                    ListItem(
                        headlineContent = { Text("切换对接站点") },
                        supportingContent = { Text(prefs.siteUrl) },
                        leadingContent = { Icon(Icons.Outlined.Public, contentDescription = null) },
                        trailingContent = { Icon(Icons.Outlined.KeyboardArrowRight, contentDescription = null) },
                        modifier = Modifier.clickable(onClick = onSwitchSite),
                        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                    )
                }
            }

            item {
                Spacer(Modifier.height(10.dp))
                Column(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalAlignment = androidx.compose.ui.Alignment.CenterHorizontally,
                ) {
                    Text(
                        "lxlovo by 夭获",
                        style = MaterialTheme.typography.labelMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                    Text(
                        "完全开源 · 完全免费",
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.outline,
                    )
                }
            }
        }
    }

    if (iconDialog) {
        AlertDialog(
            onDismissRequest = { iconDialog = false },
            title = { Text("选择软件图标") },
            text = {
                Row(horizontalArrangement = Arrangement.spacedBy(16.dp)) {
                    listOf("default" to "默认", "alt" to "紫色").forEach { (style, label) ->
                        Column(
                            modifier = Modifier.clickable {
                                prefs.appIconStyle = style
                                AppIconManager.apply(context, style)
                                iconDialog = false
                            },
                            horizontalAlignment = androidx.compose.ui.Alignment.CenterHorizontally,
                        ) {
                            Image(
                                painter = painterResource(if (style == "alt") R.mipmap.ic_launcher_alt else R.mipmap.ic_launcher),
                                contentDescription = label,
                                modifier = Modifier.size(72.dp),
                            )
                            Text(label)
                        }
                    }
                }
            },
            confirmButton = { TextButton(onClick = { iconDialog = false }) { Text("关闭") } },
        )
    }

    if (logoutDialog) {
        AlertDialog(
            onDismissRequest = { logoutDialog = false },
            title = { Text("退出登录") },
            text = { Text("退出后需要重新登录才能发帖、评论和签到。") },
            confirmButton = {
                TextButton(onClick = {
                    logoutDialog = false
                    onLogout()
                }) {
                    Text("退出", color = MaterialTheme.colorScheme.error)
                }
            },
            dismissButton = {
                TextButton(onClick = { logoutDialog = false }) { Text("取消") }
            },
        )
    }

    if (appealOpen) {
        AppealDialog(
            onDismiss = { appealOpen = false },
            onSubmitted = {
                appealOpen = false
                scope.launch { snackbarHostState.showSnackbar(it) }
            },
            api = api,
            snackbarHostState = snackbarHostState,
        )
    }
}

@Composable
private fun AppealDialog(
    api: ApiClient,
    snackbarHostState: SnackbarHostState,
    onDismiss: () -> Unit,
    onSubmitted: (String) -> Unit,
) {
    val scope = rememberCoroutineScope()
    var reason by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    AlertDialog(
        onDismissRequest = { if (!busy) onDismiss() },
        title = { Text("申请解封") },
        text = {
            Column {
                Text(
                    "请说明申诉理由，管理员会尽快处理。",
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                )
                Spacer(Modifier.height(10.dp))
                OutlinedTextField(
                    value = reason,
                    onValueChange = { reason = it.take(600) },
                    label = { Text("申诉理由") },
                    modifier = Modifier.fillMaxWidth(),
                    minLines = 3,
                    maxLines = 6,
                )
                error?.let {
                    Spacer(Modifier.height(8.dp))
                    Text(it, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.error)
                }
            }
        },
        confirmButton = {
            Button(
                onClick = {
                    if (busy) return@Button
                    if (reason.trim().length < 5) {
                        error = "请填写至少 5 个字的申诉理由。"
                        return@Button
                    }
                    busy = true
                    error = null
                    scope.launch {
                        try {
                            val message = api.appealCreate(reason.trim())
                            onSubmitted(message)
                        } catch (exception: Exception) {
                            error = exception.message ?: "提交失败，请稍后再试。"
                        } finally {
                            busy = false
                        }
                    }
                },
                enabled = !busy,
            ) {
                if (busy) {
                    CircularProgressIndicator(Modifier.size(16.dp), strokeWidth = 2.dp)
                } else {
                    Text("提交申诉")
                }
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss, enabled = !busy) { Text("取消") }
        },
    )
}

@Composable
private fun PreferenceSwitch(title: String, checked: Boolean, onChange: (Boolean) -> Unit) {
    ListItem(
        headlineContent = { Text(title) },
        trailingContent = { Switch(checked = checked, onCheckedChange = onChange) },
        colors = ListItemDefaults.colors(containerColor = Color.Transparent),
    )
}

@Composable
private fun SectionTitle(text: String) {
    Text(
        text = text,
        style = MaterialTheme.typography.labelLarge,
        fontWeight = FontWeight.Bold,
        color = MaterialTheme.colorScheme.primary,
        modifier = Modifier.padding(start = 4.dp, top = 8.dp),
    )
}

@Composable
private fun SettingsCard(content: @Composable () -> Unit) {
    Card(
        modifier = Modifier.fillMaxWidth(),
        colors = CardDefaults.cardColors(
            containerColor = MaterialTheme.colorScheme.surfaceContainerLow,
        ),
    ) {
        Column { content() }
    }
}
