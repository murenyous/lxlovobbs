package com.bbs.lxlovo.top

import android.Manifest
import android.app.Activity
import android.content.pm.PackageManager
import android.os.Build
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.BackHandler
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.AnimatedContent
import androidx.compose.animation.Crossfade
import androidx.compose.animation.scaleIn
import androidx.compose.animation.scaleOut
import androidx.compose.animation.togetherWith
import androidx.compose.animation.core.FastOutSlowInEasing
import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.animation.core.tween
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.slideInHorizontally
import androidx.compose.animation.slideOutHorizontally
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Add
import androidx.compose.material.icons.outlined.Article
import androidx.compose.material.icons.outlined.Home
import androidx.compose.material.icons.outlined.Notifications
import androidx.compose.material.icons.outlined.Person
import androidx.compose.material.icons.outlined.Refresh
import androidx.compose.material.icons.outlined.Search
import androidx.compose.material.icons.outlined.Settings

import androidx.compose.foundation.clickable
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.ui.Alignment
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.ModalDrawerSheet
import androidx.compose.material3.ListItem
import androidx.compose.material3.ListItemDefaults
import androidx.compose.ui.graphics.Color
import com.bbs.lxlovo.top.ui.LxlovoAvatar
import androidx.compose.foundation.clickable
import androidx.compose.material3.Badge
import androidx.compose.material3.BadgedBox
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.ExtendedFloatingActionButton
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.NavigationBarItemDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateListOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.zIndex
import androidx.core.content.ContextCompat
import com.bbs.lxlovo.top.data.ApiClient
import androidx.compose.foundation.Image
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.res.painterResource
import com.bbs.lxlovo.top.R
import com.bbs.lxlovo.top.data.AppPrefs
import com.bbs.lxlovo.top.work.CheckinReminderScheduler
import com.bbs.lxlovo.top.util.AppIconManager
import com.bbs.lxlovo.top.data.MeData
import com.bbs.lxlovo.top.data.UpdateInfo
import com.bbs.lxlovo.top.data.UpdateRepository
import com.bbs.lxlovo.top.data.User
import com.bbs.lxlovo.top.notify.MessageService
import com.bbs.lxlovo.top.ui.LxlovoTheme
import com.bbs.lxlovo.top.ui.UpdateFlowDialog
import com.bbs.lxlovo.top.ui.screens.AuthScreen
import com.bbs.lxlovo.top.ui.screens.AboutScreen
import com.bbs.lxlovo.top.ui.screens.AccountScreen
import com.bbs.lxlovo.top.ui.screens.BoardsScreen
import com.bbs.lxlovo.top.ui.screens.ComposePostScreen
import com.bbs.lxlovo.top.ui.screens.FollowListScreen
import com.bbs.lxlovo.top.ui.screens.HomeScreen
import com.bbs.lxlovo.top.ui.screens.LegalScreen
import com.bbs.lxlovo.top.ui.screens.MessageThreadScreen
import com.bbs.lxlovo.top.ui.screens.MessagesScreen
import com.bbs.lxlovo.top.ui.screens.NotificationsScreen
import com.bbs.lxlovo.top.ui.screens.OnlineScreen
import com.bbs.lxlovo.top.ui.screens.PostCollectionScreen
import com.bbs.lxlovo.top.ui.screens.PostDetailScreen
import com.bbs.lxlovo.top.ui.screens.PostsScreen
import com.bbs.lxlovo.top.ui.screens.ProfileEditScreen
import com.bbs.lxlovo.top.ui.screens.ProfileScreen
import com.bbs.lxlovo.top.ui.screens.RankingScreen
import com.bbs.lxlovo.top.ui.screens.LevelsScreen
import com.bbs.lxlovo.top.ui.screens.InviteScreen
import com.bbs.lxlovo.top.ui.screens.ShopScreen
import com.bbs.lxlovo.top.ui.screens.SearchScreen
import com.bbs.lxlovo.top.ui.screens.SettingsScreen
import com.bbs.lxlovo.top.ui.screens.NotificationSettingsScreen
import com.bbs.lxlovo.top.ui.screens.MedalsScreen
import com.bbs.lxlovo.top.ui.screens.CheckinTodayScreen
import com.bbs.lxlovo.top.ui.screens.RelationScreen
import com.bbs.lxlovo.top.ui.screens.GameScreen
import androidx.compose.material.icons.outlined.Casino
import androidx.compose.material.icons.outlined.Apps
import com.bbs.lxlovo.top.ui.screens.StoreScreen
import com.bbs.lxlovo.top.ui.screens.OnboardingScreen
import com.bbs.lxlovo.top.ui.screens.SiteSwitchScreen
import com.bbs.lxlovo.top.ui.screens.UpdateLogScreen
import com.bbs.lxlovo.top.ui.screens.UserProfileScreen
import com.bbs.lxlovo.top.ui.screens.VerifyScreen
import com.bbs.lxlovo.top.util.openUrl
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        AppIconManager.apply(this, AppPrefs(this).appIconStyle)
        setContent {
            LxlovoTheme {
                val splashPrefs = remember { AppPrefs(this) }
                var splashVisible by remember { mutableStateOf(splashPrefs.splashEnabled) }
                var appReady by remember { mutableStateOf(false) }
                var minSplashElapsed by remember { mutableStateOf(false) }
                LaunchedEffect(Unit) {
                    if (splashVisible) {
                        delay(900)
                        minSplashElapsed = true
                    }
                }
                LaunchedEffect(appReady, minSplashElapsed) {
                    if (appReady && minSplashElapsed) splashVisible = false
                }
                LaunchedEffect(Unit) {
                    // 启动图最长 6 秒，避免网络异常时一直卡住。
                    delay(6000)
                    minSplashElapsed = true
                    appReady = true
                }
                Box(Modifier.fillMaxSize()) {
                    LxlovoApp(onInitialLoaded = { appReady = true })
                    AnimatedVisibility(visible = splashVisible, exit = fadeOut(tween(260))) {
                        Image(
                            painter = painterResource(R.drawable.splash_default),
                            contentDescription = "启动图",
                            modifier = Modifier.fillMaxSize(),
                            contentScale = ContentScale.Crop,
                        )
                    }
                }
            }
        }
    }
}

private enum class MainTab(
    val label: String,
    val icon: ImageVector,
) {
    Home("首页", Icons.Outlined.Home),
    Articles("文章", Icons.Outlined.Article),
    Apps("应用", Icons.Outlined.Apps),
    Profile("我的", Icons.Outlined.Person),
}

private sealed interface Route {
    data object Main : Route
    data object Auth : Route
    data object Notifications : Route
    data object Messages : Route
    data object Search : Route
    data object ComposePost : Route
    data object Settings : Route
    data object Onboarding : Route
    data object SiteSwitch : Route
    data object Medals : Route
    data object CheckinToday : Route
    data object Relation : Route
    data object Game : Route
    data object NotificationSettings : Route
    data object ProfileEdit : Route
    data object UpdateLog : Route
    data object Account : Route
    data object Verify : Route
    data object Online : Route
    data object About : Route
    data object Boards : Route
    data object Favorites : Route
    data object MyPosts : Route
    data object Legal : Route
    data object Ranking : Route
    data object Shop : Route
    data object Levels : Route
    data object Invite : Route
    data class PostDetail(val id: Int, val commentId: Int? = null) : Route
    data object MyApps : Route
    data class EditPost(val id: Int) : Route
    data class UserProfile(val id: Int) : Route
    data class Follows(val id: Int, val type: String) : Route
    data class Thread(val userId: Int) : Route
    data class SearchQuery(val query: String) : Route
}

@Composable
private fun LxlovoApp(onInitialLoaded: () -> Unit = {}) {
    val context = LocalContext.current
    val prefs = remember { AppPrefs(context) }
    val api = remember { ApiClient(context) }
    val updateRepository = remember { UpdateRepository() }
    val snackbar = remember { SnackbarHostState() }
    val scope = rememberCoroutineScope()
    LaunchedEffect(Unit) { CheckinReminderScheduler.schedule(context) }

    var route by remember { mutableStateOf<Route>(if (prefs.onboarded) Route.Main else Route.Onboarding) }
    var backStack = remember { mutableStateListOf<Route>() }
    var backNavigation by remember { mutableStateOf(false) }
    var tab by rememberSaveable { mutableStateOf(MainTab.Home.name) }
    var boardFilter by remember { mutableIntStateOf(0) }
    var reloadKey by remember { mutableIntStateOf(0) }
    var currentUser by remember { mutableStateOf<User?>(null) }
    var me by remember { mutableStateOf<MeData?>(null) }
    var meLoading by remember { mutableStateOf(false) }
    var pendingRoute by remember { mutableStateOf<Route?>(null) }
    var pendingTab by remember { mutableStateOf<MainTab?>(null) }
    var checkingUpdate by remember { mutableStateOf(false) }
    var updateInfo by remember { mutableStateOf<UpdateInfo?>(null) }
    var showUpdate by remember { mutableStateOf(false) }

    val notificationPermissionLauncher = rememberLauncherForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { granted ->
        if (granted) MessageService.start(context)
    }

    fun ensureBackgroundMessaging() {
        if (!prefs.isLoggedIn || !prefs.backgroundNotifications) return
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU &&
            ContextCompat.checkSelfPermission(context, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
        ) {
            notificationPermissionLauncher.launch(Manifest.permission.POST_NOTIFICATIONS)
        } else {
            MessageService.start(context)
        }
    }

    fun setBackgroundMessaging(enabled: Boolean) {
        prefs.backgroundNotifications = enabled
        if (enabled) {
            ensureBackgroundMessaging()
        } else {
            MessageService.stop(context)
        }
    }

    fun navigate(target: Route) {
        if (target == route) return
        backNavigation = false
        backStack.add(route)
        route = target
    }

    fun goBack() {
        runCatching {
            backNavigation = true
            route = if (backStack.isNotEmpty()) backStack.removeAt(backStack.lastIndex) else Route.Main
        }.onFailure {
            route = Route.Main
        }
    }

    fun loadMe() {
        if (!prefs.isLoggedIn) {
            currentUser = null
            me = null
            return
        }
        meLoading = true
        scope.launch {
            try {
                val data = api.me()
                me = data
                currentUser = data.user
            } catch (exception: Exception) {
                if (exception is com.bbs.lxlovo.top.data.ApiException && exception.statusCode == 401) {
                    prefs.clearAuth()
                    currentUser = null
                    me = null
                }
            } finally {
                meLoading = false
            }
        }
    }

    fun requireLogin(target: Route? = null, targetTab: MainTab? = null) {
        if (currentUser != null) {
            if (target != null) navigate(target)
            if (targetTab != null) tab = targetTab.name
            return
        }
        pendingRoute = target ?: Route.Main
        pendingTab = targetTab
        navigate(Route.Auth)
    }

    fun checkForUpdate(manual: Boolean) {
        if (checkingUpdate) return
        scope.launch {
            checkingUpdate = true
            try {
                val info = updateRepository.check(BuildConfig.VERSION_CODE, BuildConfig.VERSION_NAME)
                prefs.applyBrowserDefault(info.inAppBrowserDefault)
                val latest = info.latest
                if (info.updateAvailable && latest != null) {
                    if (manual || info.forceUpdate || prefs.skippedVersionCode < latest.versionCode) {
                        updateInfo = info
                        showUpdate = true
                    } else if (manual) {
                        snackbar.showSnackbar("当前已是最新版本。")
                    }
                } else if (manual) {
                    snackbar.showSnackbar("当前已是最新版本。")
                }
            } catch (exception: Exception) {
                if (manual) snackbar.showSnackbar(exception.message ?: "检查更新失败。")
            } finally {
                checkingUpdate = false
            }
        }
    }

    fun completeAuth(user: User, message: String) {
        currentUser = user
        me = null
        val target = pendingRoute ?: Route.Main
        val targetTab = pendingTab
        backStack.clear()
        if (target != Route.Main) backStack.add(Route.Main)
        route = target
        targetTab?.let { tab = it.name }
        pendingRoute = null
        pendingTab = null
        loadMe()
        ensureBackgroundMessaging()
        if (message.isNotBlank()) {
            scope.launch { snackbar.showSnackbar(message) }
        }
    }

    fun logout() {
        scope.launch {
            try {
                api.logout()
            } catch (_: Exception) {
            }
            currentUser = null
            me = null
            backStack.clear()
            route = Route.Main
            tab = MainTab.Home.name
            MessageService.stop(context)
            snackbar.showSnackbar("已退出登录")
        }
    }

    LaunchedEffect(Unit) {
        loadMe()
        delay(1400)
        ensureBackgroundMessaging()
        checkForUpdate(false)
    }

    BackHandler(enabled = route != Route.Main) {
        goBack()
    }

    Box(modifier = Modifier.fillMaxSize()) {
        MainShell(
            api = api,
            prefs = prefs,
            tab = MainTab.valueOf(tab),
            currentUser = currentUser,
            me = me,
            meLoading = meLoading,
            unread = me?.unreadNotifications ?: 0,
            reloadKey = reloadKey,
            boardFilter = boardFilter,
            snackbar = snackbar,
            backEnabled = route == Route.Main,
            onInitialLoaded = onInitialLoaded,
            onTab = {
                tab = it.name
                if (it == MainTab.Profile && currentUser == null && prefs.isLoggedIn) loadMe()
            },
            onRefresh = {
                reloadKey++
                if (tab == MainTab.Profile.name) loadMe()
            },
            onSearch = { navigate(Route.Search) },
            onNotifications = {
                if (currentUser == null) requireLogin(Route.Notifications) else navigate(Route.Notifications)
            },
            onSettings = { navigate(Route.Settings) },
            onEditProfile = { requireLogin(Route.ProfileEdit) },
            onFavorites = { requireLogin(Route.Favorites) },
            onMyPosts = { requireLogin(Route.MyPosts) },
            onBoards = { navigate(Route.Boards) },
            onOnline = { navigate(Route.Online) },
            onAbout = { navigate(Route.About) },
            onRanking = { navigate(Route.Ranking) },
            onShop = { navigate(Route.Shop) },
            onLevels = { navigate(Route.Levels) },
            onMedals = { navigate(Route.Medals) },
            onCheckinToday = { navigate(Route.CheckinToday) },
            onRelation = { navigate(Route.Relation) },
            onGames = { navigate(Route.Game) },
            onInvite = { navigate(Route.Invite) },
            onCompose = { requireLogin(Route.ComposePost) },
            onPostClick = { navigate(Route.PostDetail(it)) },
            onUserClick = { navigate(Route.UserProfile(it)) },
            onBoardClick = {
                boardFilter = it
                tab = MainTab.Articles.name
            },
            onAllBoards = { navigate(Route.Boards) },
            onViewAllPosts = { tab = MainTab.Articles.name },
            onLogin = { requireLogin(Route.Main, MainTab.Profile) },
            onOpenMessages = {
                if (currentUser == null) requireLogin(Route.Messages) else navigate(Route.Messages)
            },
            onRefreshMe = ::loadMe,
            onUserUpdated = { currentUser = it },
            onOpenFollows = { id, type -> navigate(Route.Follows(id, type)) },
            onMyApps = { navigate(Route.MyApps) },
        )

        AnimatedVisibility(
            visible = route != Route.Main,
            enter = fadeIn(tween(180)) + slideInHorizontally(tween(220)) { it / 10 },
            exit = fadeOut(tween(120)) + slideOutHorizontally(tween(160)) { it / 12 },
        ) {
            Surface(modifier = Modifier.fillMaxSize(), color = MaterialTheme.colorScheme.background) {
                AnimatedContent(
                    targetState = route,
                    transitionSpec = {
                        if (backNavigation) {
                            (fadeIn(tween(220, easing = FastOutSlowInEasing)) +
                                slideInHorizontally(tween(300, easing = FastOutSlowInEasing)) { -it / 12 })
                                .togetherWith(
                                    fadeOut(tween(160)) +
                                        slideOutHorizontally(tween(260, easing = FastOutSlowInEasing)) { it / 14 }
                                )
                        } else {
                            (fadeIn(tween(220, easing = FastOutSlowInEasing)) +
                                slideInHorizontally(tween(320, easing = FastOutSlowInEasing)) { it / 10 })
                                .togetherWith(
                                    fadeOut(tween(160)) +
                                        slideOutHorizontally(tween(260, easing = FastOutSlowInEasing)) { -it / 14 }
                                )
                        }
                    },
                    label = "overlayRoute",
                ) { currentRoute ->
                    when (currentRoute) {
                        Route.Main -> Unit
                        Route.Auth -> AuthScreen(
            api = api,
            onAuthenticated = ::completeAuth,
            onClose = { goBack() },
            onOpenLegal = { navigate(Route.Legal) },
        )

        Route.MyApps -> StoreScreen(
            api = api,
            onUserClick = { navigate(Route.UserProfile(it)) },
            startMine = true,
        )

        is Route.PostDetail -> PostDetailScreen(
            commentId = currentRoute.commentId,
            api = api,
            prefs = prefs,
            postId = currentRoute.id,
            currentUser = currentUser,
            onBack = ::goBack,
            onRequireLogin = { requireLogin(Route.PostDetail(currentRoute.id)) },
            onUserClick = { navigate(Route.UserProfile(it)) },
            onPostClick = { navigate(Route.PostDetail(it)) },
            onEdit = { requireLogin(Route.EditPost(it)) },
            onDeleted = {
                backStack.clear()
                route = Route.Main
                reloadKey++
                loadMe()
            },
        )

        is Route.UserProfile -> UserProfileScreen(
            api = api,
            userId = currentRoute.id,
            currentUserId = currentUser?.id,
            onBack = ::goBack,
            onPostClick = { navigate(Route.PostDetail(it)) },
            onMessage = { userId ->
                if (currentUser == null) requireLogin(Route.Thread(userId)) else navigate(Route.Thread(userId))
            },
            onOpenFollows = { id, type -> navigate(Route.Follows(id, type)) },
            onLogin = { requireLogin(Route.UserProfile(currentRoute.id)) },
            onUserClick = { navigate(Route.UserProfile(it)) },
        )

        is Route.Follows -> FollowListScreen(
            api = api,
            userId = currentRoute.id,
            initialType = currentRoute.type,
            onBack = ::goBack,
            onUserClick = { navigate(Route.UserProfile(it)) },
        )

        Route.Notifications -> NotificationsScreen(
            api = api,
            onBack = ::goBack,
            onPostClick = { navigate(Route.PostDetail(it)) },
            onOpenComment = { id, commentId -> navigate(Route.PostDetail(id, commentId)) },
            onMessageClick = { userId ->
                if (currentUser == null) requireLogin(Route.Thread(userId)) else navigate(Route.Thread(userId))
            },
            onRead = ::loadMe,
        )

        Route.Messages -> MessagesScreen(
            api = api,
            onBack = ::goBack,
            onOpenThread = { navigate(Route.Thread(it)) },
        )

        is Route.Thread -> if (currentUser == null) {
            AuthScreen(
                api = api,
                onAuthenticated = ::completeAuth,
                onClose = { route = Route.Main },
                onOpenLegal = { navigate(Route.Legal) },
            )
        } else {
            MessageThreadScreen(
                api = api,
                userId = currentRoute.userId,
                currentUser = currentUser!!,
                prefs = prefs,
                onBack = ::goBack,
            )
        }

        Route.Search -> SearchScreen(
            api = api,
            initialQuery = "",
            onBack = ::goBack,
            onPostClick = { navigate(Route.PostDetail(it)) },
            onUserClick = { navigate(Route.UserProfile(it)) },
            onBoardClick = {
                boardFilter = it
                tab = MainTab.Articles.name
                route = Route.Main
            },
        )

        is Route.SearchQuery -> SearchScreen(
            api = api,
            initialQuery = currentRoute.query,
            onBack = ::goBack,
            onPostClick = { navigate(Route.PostDetail(it)) },
            onUserClick = { navigate(Route.UserProfile(it)) },
            onBoardClick = {
                boardFilter = it
                tab = MainTab.Articles.name
                route = Route.Main
            },
        )

        Route.ComposePost -> ComposePostScreen(
            api = api,
            onBack = ::goBack,
            onCreated = { id ->
                backStack.clear()
                backStack.add(Route.Main)
                route = Route.PostDetail(id)
                reloadKey++
                loadMe()
            },
        )

        Route.Medals -> MedalsScreen(api = api, onBack = ::goBack)

        Route.Game -> GameScreen(api = api, onBack = ::goBack)

        Route.Relation -> RelationScreen(
            api = api,
            currentUser = currentUser,
            onBack = ::goBack,
            onUserUpdated = { loadMe() },
        )

        Route.CheckinToday -> CheckinTodayScreen(
            api = api,
            currentUser = currentUser,
            onBack = ::goBack,
            onUserUpdated = { currentUser = it; loadMe() },
        )

        Route.NotificationSettings -> if (currentUser == null) {
            AuthScreen(api = api, onAuthenticated = ::completeAuth, onClose = { goBack() }, onOpenLegal = { navigate(Route.Legal) })
        } else {
            NotificationSettingsScreen(
                api = api,
                prefs = prefs,
                user = currentUser,
                onBack = ::goBack,
                onBackgroundNotificationsChanged = ::setBackgroundMessaging,
                onUserUpdated = { updated -> currentUser = updated; loadMe() },
            )
        }

        Route.Onboarding -> OnboardingScreen(
            onOpenSites = { navigate(Route.SiteSwitch) },
            onNext = { navigate(Route.Auth) },
            onSkip = {
                prefs.onboarded = true
                route = Route.Main
            },
        )

        Route.SiteSwitch -> SiteSwitchScreen(
            prefs = prefs,
            onBack = ::goBack,
            onSwitched = {
                prefs.onboarded = true
                currentUser = null
                me = null
                route = Route.Main
                reloadKey++
            },
        )

        Route.Settings -> SettingsScreen(
            api = api,
            prefs = prefs,
            user = currentUser,
            checking = checkingUpdate,
            snackbarHostState = snackbar,
            onBack = ::goBack,
            onLogin = { requireLogin(Route.Settings) },
            onLogout = ::logout,
            onAccount = { requireLogin(Route.Account) },
            onVerify = { requireLogin(Route.Verify) },
            onLegal = { navigate(Route.Legal) },
            onBackgroundNotificationsChanged = ::setBackgroundMessaging,
            onNotificationSettings = { navigate(Route.NotificationSettings) },
            onSwitchSite = { navigate(Route.SiteSwitch) },
            onCheckUpdate = { checkForUpdate(true) },
            onOpenLog = { navigate(Route.UpdateLog) },
            onUserUpdated = { updated ->
                currentUser = updated
                loadMe()
            },
        )

        Route.ProfileEdit -> if (currentUser == null) {
            AuthScreen(
                api = api,
                onAuthenticated = ::completeAuth,
                onClose = { goBack() },
                onOpenLegal = { navigate(Route.Legal) },
            )
        } else {
            ProfileEditScreen(
                api = api,
                user = currentUser!!,
                onBack = ::goBack,
                onUserUpdated = { updated ->
                    currentUser = updated
                    loadMe()
                },
            )
        }

        Route.Account -> if (currentUser == null) {
            AuthScreen(
                api = api,
                onAuthenticated = ::completeAuth,
                onClose = { goBack() },
                onOpenLegal = { navigate(Route.Legal) },
            )
        } else {
            AccountScreen(
                api = api,
                user = currentUser!!,
                onBack = ::goBack,
                onUserUpdated = { updated ->
                    currentUser = updated
                    loadMe()
                },
                onOpenVerify = { navigate(Route.Verify) },
            )
        }

        Route.Verify -> VerifyScreen(api = api, onBack = ::goBack)

        Route.Online -> OnlineScreen(
            api = api,
            onBack = ::goBack,
            onUserClick = { navigate(Route.UserProfile(it)) },
        )

        Route.About -> AboutScreen(
            api = api,
            onBack = ::goBack,
            onUserClick = { navigate(Route.UserProfile(it)) },
            onOpenUrl = { url -> openUrl(context, url, prefs.useInAppBrowser) },
        )

        Route.Boards -> BoardsScreen(
            api = api,
            currentUser = currentUser,
            onBack = ::goBack,
            onBoardClick = {
                boardFilter = it
                tab = MainTab.Articles.name
                route = Route.Main
            },
        )

        Route.Favorites -> PostCollectionScreen(
            api = api,
            title = "我的收藏",
            loader = { page -> api.favorites(page) },
            onBack = ::goBack,
            onPostClick = { navigate(Route.PostDetail(it)) },
            onUserClick = { navigate(Route.UserProfile(it)) },
        )

        Route.MyPosts -> PostCollectionScreen(
            api = api,
            title = "我的文章",
            loader = { page -> api.myPosts(page) },
            onBack = ::goBack,
            onPostClick = { navigate(Route.PostDetail(it)) },
            onUserClick = { navigate(Route.UserProfile(it)) },
        )

        Route.Legal -> LegalScreen(api = api, onBack = ::goBack)

        Route.Ranking -> RankingScreen(
            api = api,
            onBack = ::goBack,
            onUserClick = { navigate(Route.UserProfile(it)) },
        )

        Route.Shop -> ShopScreen(
            api = api,
            currentUserId = currentUser?.id,
            onBack = ::goBack,
            onUserUpdated = { currentUser = it },
        )

        Route.Levels -> LevelsScreen(
            api = api,
            currentLevel = currentUser?.level ?: 0,
            currentExp = currentUser?.exp ?: 0,
            onBack = ::goBack,
        )

        Route.Invite -> InviteScreen(
            api = api,
            onBack = ::goBack,
        )

        is Route.EditPost -> ComposePostScreen(
            api = api,
            editingId = currentRoute.id,
            onBack = ::goBack,
            onCreated = { id ->
                backStack.clear()
                backStack.add(Route.Main)
                route = Route.PostDetail(id)
                reloadKey++
                loadMe()
            },
        )

        Route.UpdateLog -> UpdateLogScreen(
            repository = updateRepository,
            onBack = ::goBack,
        )
                    }
                }
            }
        }
    }

    if (showUpdate && updateInfo != null) {
        UpdateFlowDialog(
            info = updateInfo!!,
            onDismiss = { skip ->
                if (skip) updateInfo?.latest?.let { prefs.skippedVersionCode = it.versionCode }
                showUpdate = false
            },
            onOpenPage = { url -> openUrl(context, url, prefs.useInAppBrowser) },
        )
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun MainShell(
    api: ApiClient,
    prefs: AppPrefs,
    tab: MainTab,
    currentUser: User?,
    me: MeData?,
    meLoading: Boolean,
    unread: Int,
    reloadKey: Int,
    boardFilter: Int,
    snackbar: SnackbarHostState,
    backEnabled: Boolean,
    onInitialLoaded: () -> Unit,
    onTab: (MainTab) -> Unit,
    onRefresh: () -> Unit,
    onSearch: () -> Unit,
    onNotifications: () -> Unit,
    onSettings: () -> Unit,
    onEditProfile: () -> Unit,
    onFavorites: () -> Unit,
    onMyPosts: () -> Unit,
    onMyApps: () -> Unit,
    onBoards: () -> Unit,
    onOnline: () -> Unit,
    onAbout: () -> Unit,
    onRanking: () -> Unit,
    onShop: () -> Unit,
    onLevels: () -> Unit,
    onMedals: () -> Unit,
    onCheckinToday: () -> Unit,
    onRelation: () -> Unit,
    onGames: () -> Unit,
    onInvite: () -> Unit,
    onCompose: () -> Unit,
    onPostClick: (Int) -> Unit,
    onUserClick: (Int) -> Unit,
    onBoardClick: (Int) -> Unit,
    onAllBoards: () -> Unit,
    onViewAllPosts: () -> Unit,
    onLogin: () -> Unit,
    onOpenMessages: () -> Unit,
    onRefreshMe: () -> Unit,
    onUserUpdated: (User) -> Unit,
    onOpenFollows: (Int, String) -> Unit,
) {
    val context = LocalContext.current
    var drawerOpen by remember { mutableStateOf(false) }
    val drawerState = androidx.compose.material3.rememberDrawerState(androidx.compose.material3.DrawerValue.Closed)
    val drawerScope = rememberCoroutineScope()
    BackHandler(enabled = drawerState.isOpen) { drawerScope.launch { drawerState.close() } }
    BackHandler(enabled = backEnabled) {
        if (tab != MainTab.Home) onTab(MainTab.Home) else {
            val activity = context as? Activity
            if (activity != null && !activity.isFinishing) activity.finish()
        }
    }

    androidx.compose.material3.ModalNavigationDrawer(
        drawerState = drawerState,
        drawerContent = {
            androidx.compose.material3.ModalDrawerSheet(modifier = Modifier.width(320.dp)) {
                MainDrawerContent(currentUser, me, onNotifications, onOpenMessages, onRanking, onShop, onMedals, onRelation, onCheckinToday, onSettings, onMyApps = onMyApps) {
                    drawerScope.launch { drawerState.close() }
                }
            }
        },
    ) {
    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Column(modifier = Modifier.clickable { drawerScope.launch { drawerState.open() } }) {
                        Text("lxlovo", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.ExtraBold)
                        Text(
                            tab.label,
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }
                },
                actions = {
                    IconButton(onClick = onGames) {
                        Icon(Icons.Outlined.Casino, contentDescription = "游戏")
                    }
                    IconButton(onClick = onSearch) {
                        Icon(Icons.Outlined.Search, contentDescription = "搜索")
                    }
                    IconButton(onClick = onRefresh) {
                        Icon(Icons.Outlined.Refresh, contentDescription = "刷新")
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = MaterialTheme.colorScheme.surface.copy(alpha = 0.96f),
                ),
            )
        },
        bottomBar = {
            NavigationBar(containerColor = MaterialTheme.colorScheme.surfaceContainer) {
                MainTab.entries.filter { it != MainTab.Apps }.forEach { item ->
                    NavigationBarItem(
                        selected = item == tab,
                        onClick = { onTab(item) },
                        icon = { Icon(item.icon, contentDescription = item.label) },
                        label = { Text(item.label) },
                        colors = NavigationBarItemDefaults.colors(
                            selectedIconColor = MaterialTheme.colorScheme.onPrimaryContainer,
                            indicatorColor = MaterialTheme.colorScheme.primaryContainer,
                            selectedTextColor = MaterialTheme.colorScheme.onSurface,
                        ),
                    )
                }
            }
        },
        floatingActionButton = {
            if (tab != MainTab.Profile && tab != MainTab.Apps) {
                ExtendedFloatingActionButton(
                    onClick = onCompose,
                    icon = { Icon(Icons.Outlined.Add, contentDescription = null) },
                    text = { Text("发帖") },
                )
            }
        },
        snackbarHost = { SnackbarHost(snackbar) },
    ) { padding ->
        Box(Modifier.fillMaxSize().padding(padding)) {
            val homeAlpha by animateFloatAsState(
                targetValue = if (tab == MainTab.Home) 1f else 0f,
                animationSpec = tween(150),
                label = "homeAlpha",
            )
            val articlesAlpha by animateFloatAsState(
                targetValue = if (tab == MainTab.Articles) 1f else 0f,
                animationSpec = tween(150),
                label = "articlesAlpha",
            )
            val profileAlpha by animateFloatAsState(
                targetValue = if (tab == MainTab.Profile) 1f else 0f,
                animationSpec = tween(150),
                label = "profileAlpha",
            )
            HomeScreen(
                api = api,
                reloadKey = reloadKey,
                onPostClick = onPostClick,
                onUserClick = onUserClick,
                onBoardClick = { onBoardClick(it.id) },
                onAllBoards = onAllBoards,
                onViewAllPosts = onViewAllPosts,
                onOpenLink = { url ->
                    val resolved = if (url.startsWith("http://") || url.startsWith("https://")) {
                        url
                    } else {
                        BuildConfig.SITE_URL + url.trimStart('/')
                    }
                    openUrl(context, resolved, prefs.useInAppBrowser)
                },
                onInitialLoaded = onInitialLoaded,
                modifier = Modifier
                    .fillMaxSize()
                    .graphicsLayer { alpha = homeAlpha }
                    .zIndex(if (tab == MainTab.Home) 1f else 0f),
            )
            PostsScreen(
                api = api,
                reloadKey = reloadKey,
                initialBoardId = boardFilter,
                onBoardChanged = onBoardClick,
                onPostClick = onPostClick,
                onUserClick = onUserClick,
                modifier = Modifier
                    .fillMaxSize()
                    .graphicsLayer { alpha = articlesAlpha }
                    .zIndex(if (tab == MainTab.Articles) 1f else 0f),
            )
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .graphicsLayer { alpha = if (tab == MainTab.Apps) 1f else profileAlpha }
                    .zIndex(if (tab == MainTab.Profile || tab == MainTab.Apps) 1f else 0f),
            ) {
                if (tab == MainTab.Apps) {
                    StoreScreen(api = api, onUserClick = onUserClick)
                } else {
                ProfileScreen(
                    api = api,
                    user = currentUser,
                    me = me,
                    loading = meLoading,
                    loggedIn = prefs.isLoggedIn,
                    onLogin = onLogin,
                    onOpenNotifications = onNotifications,
                    onOpenMessages = onOpenMessages,
                    onOpenSettings = onSettings,
                    onEditProfile = onEditProfile,
                    onOpenFavorites = onFavorites,
                    onOpenMyPosts = onMyPosts,
                    onOpenMyApps = onMyApps,
                    onOpenBoards = onBoards,
                    onOpenOnline = onOnline,
                    onOpenAbout = onAbout,
                    onOpenRanking = onRanking,
                    onOpenShop = onShop,
                    onOpenLevels = onLevels,
                    onOpenMedals = onMedals,
                    onOpenCheckinToday = onCheckinToday,
                    onOpenRelation = onRelation,
                    onOpenInvite = onInvite,
                    onOpenFollows = onOpenFollows,
                    onPostClick = onPostClick,
                    onUserClick = onUserClick,
                    onUserUpdated = onUserUpdated,
                    onRefreshMe = onRefreshMe,
                )
                }
            }
        }
    }
    }
    if (false) {
        androidx.compose.ui.window.Dialog(
            onDismissRequest = { drawerOpen = false },
            properties = androidx.compose.ui.window.DialogProperties(usePlatformDefaultWidth = false),
        ) {
            androidx.compose.foundation.layout.Row(Modifier.fillMaxSize()) {
                ModalDrawerSheet(
                    modifier = Modifier.fillMaxSize().weight(0.82f),
                ) {
                    androidx.compose.foundation.layout.Column(
                        Modifier.fillMaxSize().padding(18.dp).verticalScroll(androidx.compose.foundation.rememberScrollState()),
                    ) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            if (currentUser != null) LxlovoAvatar(currentUser, 58)
                            Spacer(Modifier.width(12.dp))
                            Column {
                                Text(currentUser?.username ?: "未登录", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                                Text("Lv.${currentUser?.level ?: 0} ${currentUser?.levelName.orEmpty()}", style = MaterialTheme.typography.labelSmall)
                                if (currentUser?.vipActive == true) Text(currentUser.vipLabel, color = MaterialTheme.colorScheme.primary)
                            }
                        }
                        Spacer(Modifier.height(14.dp))
                        Row(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                            Text("金币 ${me?.user?.coins ?: 0}", style = MaterialTheme.typography.labelMedium)
                            Text("经验 ${currentUser?.exp ?: 0}", style = MaterialTheme.typography.labelMedium)
                            Text("签到 ${me?.user?.checkinStreak ?: 0} 天", style = MaterialTheme.typography.labelMedium)
                        }
                        HorizontalDivider(Modifier.padding(vertical = 12.dp))
                        listOf(
                            "通知" to onNotifications,
                            "私信" to onOpenMessages,
                            "排行榜" to onRanking,
                            "商城" to onShop,
                            "我的勋章" to onMedals,
                            "账号关联" to onRelation,
                            "签到日历" to onCheckinToday,
                            "设置" to onSettings,
                        ).forEach { (label, action) ->
                            ListItem(
                                headlineContent = { Text(label) },
                                modifier = Modifier.clickable { drawerOpen = false; action() },
                                colors = ListItemDefaults.colors(containerColor = Color.Transparent),
                            )
                        }
                    }
                }
                Box(Modifier.fillMaxSize().weight(0.18f).clickable { drawerOpen = false })
            }
        }
    }

}


@Composable
private fun MainDrawerContent(
    currentUser: User?,
    me: MeData?,
    onNotifications: () -> Unit,
    onMessages: () -> Unit,
    onRanking: () -> Unit,
    onShop: () -> Unit,
    onMedals: () -> Unit,
    onRelation: () -> Unit,
    onCheckinToday: () -> Unit,
    onSettings: () -> Unit,
    onMyApps: () -> Unit,
    onAction: () -> Unit,
) {
    Column(Modifier.width(320.dp).fillMaxSize().padding(18.dp).verticalScroll(rememberScrollState())) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            if (currentUser != null) LxlovoAvatar(currentUser, 58)
            Spacer(Modifier.width(12.dp))
            Column {
                Text(currentUser?.username ?: "未登录", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                Text("Lv.${currentUser?.level ?: 0} ${currentUser?.levelName.orEmpty()}", style = MaterialTheme.typography.labelSmall)
                if (currentUser?.vipActive == true) Text(currentUser.vipLabel, color = MaterialTheme.colorScheme.primary)
            }
        }
        Spacer(Modifier.height(14.dp))
        Row(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            Text("金币 ${me?.user?.coins ?: 0}", style = MaterialTheme.typography.labelMedium)
            Text("经验 ${currentUser?.exp ?: 0}", style = MaterialTheme.typography.labelMedium)
            Text("签到 ${me?.user?.checkinStreak ?: 0} 天", style = MaterialTheme.typography.labelMedium)
        }
        HorizontalDivider(Modifier.padding(vertical = 12.dp))
        listOf(
            "通知" to onNotifications,
            "私信" to onMessages,
            "排行榜" to onRanking,
            "商城" to onShop,
            "我的勋章" to onMedals,
            "账号关联" to onRelation,
            "签到日历" to onCheckinToday,
            "我的应用" to onMyApps,
            "设置" to onSettings,
        ).forEach { (label, action) ->
            ListItem(
                headlineContent = { Text(label) },
                modifier = Modifier.clickable { onAction(); action() },
                colors = ListItemDefaults.colors(containerColor = Color.Transparent),
            )
        }
    }
}
