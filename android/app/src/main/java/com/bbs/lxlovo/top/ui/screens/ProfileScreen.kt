package com.bbs.lxlovo.top.ui.screens

import androidx.compose.foundation.clickable
import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.animateContentSize
import androidx.compose.animation.core.tween
import androidx.compose.animation.expandVertically
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.shrinkVertically
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Article
import androidx.compose.material.icons.outlined.Storefront
import androidx.compose.material.icons.outlined.Block
import androidx.compose.material.icons.outlined.CalendarMonth
import androidx.compose.material.icons.outlined.Close
import androidx.compose.material.icons.outlined.ChevronLeft
import androidx.compose.material.icons.outlined.ChevronRight
import androidx.compose.material.icons.outlined.Edit
import androidx.compose.material.icons.outlined.Email
import androidx.compose.material.icons.outlined.FavoriteBorder
import androidx.compose.material.icons.outlined.Forum
import androidx.compose.material.icons.outlined.Info
import androidx.compose.material.icons.outlined.Login
import androidx.compose.material.icons.outlined.Notifications
import androidx.compose.material.icons.outlined.Leaderboard
import androidx.compose.material.icons.outlined.CardGiftcard
import androidx.compose.material.icons.outlined.ShoppingCart
import androidx.compose.material.icons.outlined.Star
import androidx.compose.material.icons.outlined.People
import androidx.compose.material.icons.outlined.Settings
import androidx.compose.material.icons.outlined.EmojiEvents
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.FilledTonalButton
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Brush
import androidx.compose.foundation.layout.offset
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.AccountRestriction
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.CheckinRecord
import com.bbs.lxlovo.top.data.MeData
import com.bbs.lxlovo.top.data.User
import com.bbs.lxlovo.top.ui.BoardPill
import com.bbs.lxlovo.top.ui.EmailVerifiedChip
import com.bbs.lxlovo.top.ui.EmptyBox
import com.bbs.lxlovo.top.ui.LxlovoAvatar
import com.bbs.lxlovo.top.ui.PostCard
import com.bbs.lxlovo.top.ui.SectionHeader
import com.bbs.lxlovo.top.ui.UserBadges
import com.bbs.lxlovo.top.ui.VipBadge
import com.bbs.lxlovo.top.ui.vipNameColor
import com.bbs.lxlovo.top.ui.formatChineseDate
import java.util.Calendar
import java.util.Locale
import kotlinx.coroutines.launch

@Composable
fun ProfileScreen(
    api: ApiClient,
    user: User?,
    me: MeData?,
    loading: Boolean,
    loggedIn: Boolean,
    onLogin: () -> Unit,
    onOpenNotifications: () -> Unit,
    onOpenMessages: () -> Unit,
    onOpenSettings: () -> Unit,
    onEditProfile: () -> Unit,
    onOpenFavorites: () -> Unit,
    onOpenMyPosts: () -> Unit,
    onOpenMyApps: () -> Unit = {},
    onOpenBoards: () -> Unit,
    onOpenOnline: () -> Unit,
    onOpenAbout: () -> Unit,
    onOpenRanking: () -> Unit,
    onOpenShop: () -> Unit,
    onOpenLevels: () -> Unit,
    onOpenMedals: () -> Unit,
    onOpenCheckinToday: () -> Unit,
    onOpenRelation: () -> Unit,
    onOpenInvite: () -> Unit,
    onOpenFollows: (Int, String) -> Unit,
    onPostClick: (Int) -> Unit,
    onUserClick: (Int) -> Unit,
    onUserUpdated: (User) -> Unit,
    onRefreshMe: () -> Unit,
    modifier: Modifier = Modifier,
) {
    if (user == null) {
        if (loggedIn && loading) {
            Box(modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                CircularProgressIndicator()
            }
            return
        }
        Column(
            modifier = modifier.fillMaxSize().padding(24.dp),
            verticalArrangement = Arrangement.Center,
            horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            Icon(
                Icons.Outlined.Forum,
                contentDescription = null,
                modifier = Modifier.size(64.dp),
                tint = MaterialTheme.colorScheme.primary,
            )
            Spacer(Modifier.height(16.dp))
            Text("还没有登录", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
            Text(
                "登录后可以发帖、评论、签到和收发私信",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
            Spacer(Modifier.height(18.dp))
            Button(onClick = onLogin) {
                Icon(Icons.Outlined.Login, contentDescription = null, modifier = Modifier.size(18.dp))
                Spacer(Modifier.width(8.dp))
                Text("登录 / 注册")
            }
            Spacer(Modifier.height(10.dp))
            TextButton(onClick = onOpenSettings) { Text("设置") }
        }
        return
    }

    if (me == null || loading) {
        Box(modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
            CircularProgressIndicator()
        }
        return
    }

    val profile = me.user
    val scope = rememberCoroutineScope()
    var checkingIn by remember { mutableStateOf(false) }
    var calendarOpen by remember { mutableStateOf(false) }
    var recentExpanded by remember { mutableStateOf(false) }
    var checkinMessage by remember { mutableStateOf<String?>(null) }
    var checkinError by remember { mutableStateOf<String?>(null) }
    var restrictionDismissed by remember { mutableStateOf(false) }

    val restrictions = remember(me, profile) {
        me.restrictions.ifEmpty {
            buildList {
                if (profile.status == "banned") {
                    add(AccountRestriction("ban", profile.banReason, profile.bannedUntil))
                }
                if (profile.isMuted) {
                    add(AccountRestriction("mute", profile.muteReason, profile.mutedUntil))
                }
            }
        }
    }

    LazyColumn(
        modifier = modifier.fillMaxSize(),
        contentPadding = PaddingValues(start = 16.dp, end = 16.dp, top = 12.dp, bottom = 28.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp),
    ) {
        item {
            Card(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(26.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.primaryContainer),
            ) {
                Column(modifier = Modifier.padding(20.dp)) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        LxlovoAvatar(
                            profile,
                            72,
                            Modifier.clickable(onClick = onEditProfile),
                        )
                        Spacer(Modifier.width(16.dp))
                        Column(modifier = Modifier.weight(1f)) {
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Text(
                                    profile.username,
                                    style = MaterialTheme.typography.headlineSmall,
                                    fontWeight = FontWeight.ExtraBold,
                                    color = vipNameColor(profile) ?: MaterialTheme.colorScheme.onSurface,
                                    maxLines = 1,
                                    overflow = TextOverflow.Ellipsis,
                                )
                                if (profile.vipActive) {
                                    Spacer(Modifier.width(6.dp))
                                    VipBadge(profile)
                                }
                                Spacer(Modifier.width(8.dp))
                                BoardPill("Lv.${profile.level}", profile.levelColor)
                            }
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Text(
                                    profile.levelName,
                                    style = MaterialTheme.typography.labelMedium,
                                    color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.72f),
                                )
                                if (profile.emailVerified) {
                                    Spacer(Modifier.width(6.dp))
                                    EmailVerifiedChip()
                                }
                            }
                            Spacer(Modifier.height(6.dp))
                            UserBadges(profile, 3)
                        }
                    }
                    if (profile.bio.isNotBlank()) {
                        Spacer(Modifier.height(14.dp))
                        Text(
                            profile.bio,
                            style = MaterialTheme.typography.bodyMedium,
                            color = MaterialTheme.colorScheme.onPrimaryContainer,
                        )
                    }
                    Spacer(Modifier.height(8.dp))
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        if (profile.vipActive) {
                            VipBadge(profile)
                            Spacer(Modifier.width(6.dp))
                            Text(
                                if (profile.vipPermanent) "永久会员 · 点击续费"
                                else "会员剩余 ${profile.vipRemainingDays} 天 · 点击续费",
                                style = MaterialTheme.typography.labelSmall,
                                color = vipNameColor(profile) ?: MaterialTheme.colorScheme.primary,
                            )
                        } else {
                            Text(
                                "开通会员，享受签到加成与专属标识",
                                style = MaterialTheme.typography.labelSmall,
                                color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.7f),
                            )
                        }
                        Spacer(Modifier.weight(1f))
                        TextButton(onClick = onOpenShop) {
                            Text(if (profile.vipActive) "续费" else "商城")
                        }
                    }
                    Spacer(Modifier.height(12.dp))
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        TextButton(onClick = onEditProfile) {
                            Icon(Icons.Outlined.Edit, contentDescription = null, modifier = Modifier.size(15.dp))
                            Spacer(Modifier.width(4.dp))
                            Text("编辑资料")
                        }
                        Spacer(Modifier.weight(1f))
                        Text(
                            if (profile.createdAt != null) "加入于 ${formatChineseDate(profile.createdAt)}" else "",
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.62f),
                        )
                    }
                    Spacer(Modifier.height(6.dp))
                    LinearProgressIndicator(
                        progress = { profile.levelProgress / 100f },
                        modifier = Modifier.fillMaxWidth(),
                        color = MaterialTheme.colorScheme.primary,
                        trackColor = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.16f),
                    )
                    Spacer(Modifier.height(5.dp))
                    Text(
                        "经验 ${profile.exp} · 距离下一级还差 ${profile.toNext}",
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.7f),
                    )
                }
            }
        }

        // 封禁 / 禁言状态
        restrictions.forEach { restriction ->
            item(key = "restriction-${restriction.type}") {
                Card(
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.errorContainer),
                    shape = RoundedCornerShape(20.dp),
                ) {
                    Row(modifier = Modifier.padding(16.dp), verticalAlignment = Alignment.Top) {
                        Icon(
                            Icons.Outlined.Block,
                            contentDescription = null,
                            tint = MaterialTheme.colorScheme.onErrorContainer,
                        )
                        Spacer(Modifier.width(10.dp))
                        Column(modifier = Modifier.weight(1f)) {
                            Text(
                                if (restriction.isBan) "账号已被封禁" else "账号已被禁言",
                                style = MaterialTheme.typography.titleSmall,
                                fontWeight = FontWeight.Bold,
                                color = MaterialTheme.colorScheme.onErrorContainer,
                            )
                            Spacer(Modifier.height(3.dp))
                            Text(
                                restriction.reason.ifBlank {
                                    if (restriction.isBan) "你暂时无法在社区内发言。" else "你暂时无法发帖或评论。"
                                },
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onErrorContainer,
                            )
                            if (!restriction.until.isNullOrBlank()) {
                                Spacer(Modifier.height(3.dp))
                                Text(
                                    "解除时间：${formatChineseDate(restriction.until)}",
                                    style = MaterialTheme.typography.labelSmall,
                                    color = MaterialTheme.colorScheme.onErrorContainer,
                                )
                            }
                            Spacer(Modifier.height(6.dp))
                            Text(
                                "如需申诉，可在「设置 → 申请解封」中提交理由。",
                                style = MaterialTheme.typography.labelSmall,
                                color = MaterialTheme.colorScheme.onErrorContainer.copy(alpha = 0.8f),
                            )
                        }
                    }
                }
            }
        }

        if (!profile.emailVerified && !restrictionDismissed) {
            item {
                Card(
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.tertiaryContainer),
                    shape = RoundedCornerShape(18.dp),
                ) {
                    Row(
                        modifier = Modifier.padding(14.dp),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Icon(
                            Icons.Outlined.Email,
                            contentDescription = null,
                            tint = MaterialTheme.colorScheme.onTertiaryContainer,
                        )
                        Spacer(Modifier.width(10.dp))
                        Text(
                            "邮箱尚未验证。部分发帖、评论功能可能受限，请前往网站完成验证。",
                            modifier = Modifier.weight(1f),
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onTertiaryContainer,
                        )
                        TextButton(onClick = { restrictionDismissed = true }) { Text("知道了") }
                    }
                }
            }
        }

        item {
            Row(horizontalArrangement = Arrangement.spacedBy(10.dp), modifier = Modifier.fillMaxWidth()) {
                StatCard("发帖", me.stats.posts, Modifier.weight(1f), onOpenMyPosts)
                StatCard("评论", me.stats.comments, Modifier.weight(1f), onOpenMyPosts)
                StatCard("获赞", me.stats.likes, Modifier.weight(1f), onOpenMyPosts)
                StatCard("收藏", me.stats.favorites, Modifier.weight(1f), onOpenFavorites)
            }
        }

        item {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(8.dp),
            ) {
                TextButton(
                    onClick = { onOpenFollows(profile.id, "following") },
                    modifier = Modifier.weight(1f),
                ) {
                    Text("关注 ${profile.followingCount}")
                }
                TextButton(
                    onClick = { onOpenFollows(profile.id, "followers") },
                    modifier = Modifier.weight(1f),
                ) {
                    Text("粉丝 ${profile.followersCount}")
                }
            }
        }

        item {
            Card(
                modifier = Modifier.fillMaxWidth().clickable(onClick = onOpenCheckinToday),
                shape = RoundedCornerShape(22.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceContainerLow),
            ) {
                Column(modifier = Modifier.padding(18.dp)) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text("每日签到", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                            Text(
                                if (me.checkedInToday) {
                                    "今天已签到 · 连续 ${profile.checkinStreak} 天"
                                } else {
                                    "连续签到可获得经验与金币"
                                },
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                        Spacer(Modifier.width(12.dp))
                        if (me.checkedInToday) {
                            Surface(
                                shape = RoundedCornerShape(50),
                                color = MaterialTheme.colorScheme.primaryContainer,
                            ) {
                                Text(
                                    "已签到",
                                    modifier = Modifier.padding(horizontal = 14.dp, vertical = 8.dp),
                                    style = MaterialTheme.typography.labelMedium,
                                    color = MaterialTheme.colorScheme.onPrimaryContainer,
                                )
                            }
                        } else {
                            Button(
                                onClick = {
                                    if (checkingIn) return@Button
                                    checkingIn = true
                                    checkinError = null
                                    checkinMessage = null
                                    scope.launch {
                                        try {
                                            val result = api.checkin()
                                            checkinMessage = result.message
                                            onUserUpdated(result.user)
                                            onRefreshMe()
                                        } catch (exception: Exception) {
                                            checkinError = exception.message ?: "签到失败。"
                                        } finally {
                                            checkingIn = false
                                        }
                                    }
                                },
                                enabled = !checkingIn,
                            ) {
                                if (checkingIn) {
                                    CircularProgressIndicator(
                                        modifier = Modifier.size(16.dp),
                                        strokeWidth = 2.dp,
                                        color = MaterialTheme.colorScheme.onPrimary,
                                    )
                                } else {
                                    Text("签到")
                                }
                            }
                        }
                    }
                    if (checkinMessage != null || checkinError != null) {
                        Spacer(Modifier.height(8.dp))
                        Text(
                            checkinError ?: checkinMessage!!,
                            style = MaterialTheme.typography.bodySmall,
                            color = if (checkinError != null) MaterialTheme.colorScheme.error else MaterialTheme.colorScheme.primary,
                        )
                    }
                    Spacer(Modifier.height(10.dp))
                    Text(
                        "金币 ${profile.coins} · 经验 ${profile.exp}",
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.outline,
                    )
                    if (profile.vipActive && profile.vipMultiplier > 1) {
                        Spacer(Modifier.height(4.dp))
                        Text(
                            "会员签到奖励 ${profile.vipMultiplier} 倍",
                            style = MaterialTheme.typography.labelSmall,
                            color = vipNameColor(profile) ?: MaterialTheme.colorScheme.primary,
                            fontWeight = FontWeight.SemiBold,
                        )
                    }
                }
            }
        }

        item {
            Text(
                "快捷功能",
                style = MaterialTheme.typography.titleSmall,
                fontWeight = FontWeight.Bold,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.padding(horizontal = 4.dp, vertical = 2.dp),
            )
        }

        item {
            Card(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(22.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceContainerLow),
            ) {
                QuickAction(
                    icon = Icons.Outlined.Leaderboard,
                    title = "排行榜",
                    subtitle = "连续签到 · 用户等级 · 金币数量",
                    onClick = onOpenRanking,
                )
            }
        }

        item {
            Card(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(22.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceContainerLow),
            ) {
                QuickAction(
                    icon = Icons.Outlined.ShoppingCart,
                    title = "会员商城",
                    subtitle = "VIP · SVIP · LVIP 金币购买与续费",
                    onClick = onOpenShop,
                )
            }
        }

        item {
            Card(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(22.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceContainerLow),
            ) {
                QuickAction(
                    icon = Icons.Outlined.Star,
                    title = "用户等级",
                    subtitle = "查看全部等级与经验要求",
                    onClick = onOpenLevels,
                )
            }
        }

        item {
            Card(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(22.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceContainerLow),
            ) {
                QuickAction(
                    icon = Icons.Outlined.CardGiftcard,
                    title = "邀请好友",
                    subtitle = "复制邀请码，好友得一个月 VIP",
                    onClick = onOpenInvite,
                )
            }
        }

        item {
            Card(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(22.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceContainerLow),
            ) {
                Column {
                    QuickAction(
                        icon = Icons.Outlined.Notifications,
                        title = "通知",
                        subtitle = if (me.unreadNotifications > 0) "${me.unreadNotifications} 条未读" else "查看全部通知",
                        onClick = onOpenNotifications,
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    QuickAction(
                        icon = Icons.Outlined.Forum,
                        title = "私信",
                        subtitle = if (me.unreadMessages > 0) "${me.unreadMessages} 条未读" else "和社区成员聊天",
                        onClick = onOpenMessages,
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    QuickAction(
                        icon = Icons.Outlined.FavoriteBorder,
                        title = "我的收藏",
                        subtitle = "收藏过的文章",
                        onClick = onOpenFavorites,
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    QuickAction(
                        icon = Icons.Outlined.Article,
                        title = "我的文章",
                        subtitle = "管理自己发布的文章",
                        onClick = onOpenMyPosts,
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    QuickAction(
                        icon = Icons.Outlined.Storefront,
                        title = "我的应用",
                        subtitle = "管理自己发布的应用",
                        onClick = onOpenMyApps,
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    QuickAction(
                        icon = Icons.Outlined.Forum,
                        title = "论坛板块",
                        subtitle = "浏览全部板块",
                        onClick = onOpenBoards,
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    QuickAction(
                        icon = Icons.Outlined.People,
                        title = "在线用户",
                        subtitle = "看看谁正在社区里",
                        onClick = onOpenOnline,
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    QuickAction(
                        icon = Icons.Outlined.Info,
                        title = "关于 lxlovo",
                        subtitle = "社区介绍、数据与友情链接",
                        onClick = onOpenAbout,
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    QuickAction(
                        icon = Icons.Outlined.FavoriteBorder,
                        title = "账号关联",
                        subtitle = "关联另一个账号，提升亲密度",
                        onClick = onOpenRelation,
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    QuickAction(
                        icon = Icons.Outlined.EmojiEvents,
                        title = "我的勋章",
                        subtitle = "查看已获得的勋章",
                        onClick = onOpenMedals,
                    )
                    HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f))
                    QuickAction(
                        icon = Icons.Outlined.Settings,
                        title = "设置",
                        subtitle = "账号安全、通知、隐私与更新",
                        onClick = onOpenSettings,
                    )
                }
            }
        }

        item {
            Row(
                modifier = Modifier.fillMaxWidth().clickable { recentExpanded = !recentExpanded }.padding(horizontal = 4.dp, vertical = 8.dp),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Text("最近发布", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, modifier = Modifier.weight(1f))
                Text(if (recentExpanded) "收起" else "展开", style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.primary)
            }
        }
        if (recentExpanded) {
            if (me.recentPosts.isEmpty()) {
                item { EmptyBox("还没有发布过文章") }
            } else {
                items(me.recentPosts, key = { it.id }) { post ->
                    PostCard(post, { onPostClick(post.id) }, onUserClick)
                }
            }
        }
    }

    if (calendarOpen) {
        androidx.compose.ui.window.Dialog(
            onDismissRequest = { calendarOpen = false },
            properties = androidx.compose.ui.window.DialogProperties(usePlatformDefaultWidth = false),
        ) {
            Surface(modifier = Modifier.fillMaxSize(), color = MaterialTheme.colorScheme.background) {
                Column(modifier = Modifier.padding(18.dp)) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Text("签到日历", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
                        Spacer(Modifier.weight(1f))
                        IconButton(onClick = { calendarOpen = false }) {
                            Icon(Icons.Outlined.Close, contentDescription = "关闭")
                        }
                    }
                    Spacer(Modifier.height(8.dp))
                    Button(
                        onClick = {
                            scope.launch {
                                runCatching { api.checkin() }
                                    .onSuccess { onUserUpdated(it.user); onRefreshMe() }
                                calendarOpen = false
                            }
                        },
                        enabled = !me.checkedInToday && !checkingIn,
                        modifier = Modifier.fillMaxWidth(),
                    ) { Text(if (me.checkedInToday) "今天已签到" else "立即签到") }
                    Spacer(Modifier.height(12.dp))
                    TodayCheckinList(api)
                }
            }
        }
    }
}

@Composable
private fun TodayCheckinList(api: ApiClient) {
    var items by remember { mutableStateOf<List<com.bbs.lxlovo.top.data.RankingEntry>>(emptyList()) }
    var loading by remember { mutableStateOf(true) }
    LaunchedEffect(Unit) {
        runCatching { api.ranking("checkin_today") }.onSuccess { items = it }
        loading = false
    }
    Column(modifier = Modifier.fillMaxWidth()) {
        Text("今日签到用户", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
        Spacer(Modifier.height(8.dp))
        if (loading) {
            CircularProgressIndicator(Modifier.size(22.dp), strokeWidth = 2.dp)
        } else if (items.isEmpty()) {
            Text("今天还没有人签到。", color = MaterialTheme.colorScheme.onSurfaceVariant)
        } else {
            items.forEachIndexed { index, entry ->
                Surface(
                    modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp),
                    shape = RoundedCornerShape(18.dp),
                    color = MaterialTheme.colorScheme.surfaceContainerLow,
                ) {
                    Row(
                        modifier = Modifier.padding(12.dp),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Text(
                            "${index + 1}",
                            modifier = Modifier.width(30.dp),
                            fontWeight = FontWeight.Black,
                            color = if (index < 3) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.outline,
                        )
                        LxlovoAvatar(entry.user, 38)
                        Spacer(Modifier.width(9.dp))
                        Text(entry.user.username, modifier = Modifier.weight(1f), fontWeight = FontWeight.SemiBold)
                        Text(
                            entry.checkedAt?.takeLast(8).orEmpty(),
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.outline,
                        )
                    }
                }
            }
        }
    }
}

/** 签到日历：默认只展示本周，可展开按月浏览并切换月份。 */
@Composable
private fun CheckinCalendar(history: List<CheckinRecord>) {
    var expanded by remember { mutableStateOf(false) }
    var monthOffset by remember { mutableIntStateOf(0) }
    val checked = remember(history) { history.map { it.date }.toSet() }
    val today = remember { dayString(Calendar.getInstance()) }

    Column(modifier = Modifier.animateContentSize(tween(240))) {
        AnimatedVisibility(
            visible = !expanded,
            enter = fadeIn(tween(180)) + expandVertically(tween(260)),
            exit = fadeOut(tween(100)) + shrinkVertically(tween(200)),
        ) {
            val weekStart = remember {
                Calendar.getInstance().apply {
                    val delta = (get(Calendar.DAY_OF_WEEK) + 5) % 7
                    add(Calendar.DAY_OF_MONTH, -delta)
                    set(Calendar.HOUR_OF_DAY, 0)
                    set(Calendar.MINUTE, 0)
                    set(Calendar.SECOND, 0)
                    set(Calendar.MILLISECOND, 0)
                }
            }
            val weekDates = (0 until 7).map { index ->
                val day = (weekStart.clone() as Calendar).apply { add(Calendar.DAY_OF_MONTH, index) }
                day
            }
            val weekChecked = weekDates.count { dayString(it) in checked }

            Row(verticalAlignment = Alignment.CenterVertically) {
                Icon(
                    Icons.Outlined.CalendarMonth,
                    contentDescription = null,
                    modifier = Modifier.size(17.dp),
                    tint = MaterialTheme.colorScheme.primary,
                )
                Spacer(Modifier.width(6.dp))
                Text(
                    "本周签到",
                    style = MaterialTheme.typography.labelMedium,
                    fontWeight = FontWeight.Bold,
                    modifier = Modifier.weight(1f),
                )
                Text(
                    "$weekChecked/7 天",
                    style = MaterialTheme.typography.labelSmall,
                    color = MaterialTheme.colorScheme.primary,
                )
            }
            Spacer(Modifier.height(8.dp))
            Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                listOf("一", "二", "三", "四", "五", "六", "日").forEach {
                    Text(
                        it,
                        modifier = Modifier.weight(1f),
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.outline,
                        textAlign = androidx.compose.ui.text.style.TextAlign.Center,
                    )
                }
            }
            Spacer(Modifier.height(4.dp))
            Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                weekDates.forEach { day ->
                    val date = dayString(day)
                    CheckinCell(
                        dayNumber = day.get(Calendar.DAY_OF_MONTH),
                        checked = date in checked,
                        isToday = date == today,
                        modifier = Modifier.weight(1f),
                    )
                }
            }
            Spacer(Modifier.height(8.dp))
            FilledTonalButton(
                onClick = { expanded = true },
                modifier = Modifier.fillMaxWidth(),
            ) {
                Icon(Icons.Outlined.CalendarMonth, contentDescription = null, modifier = Modifier.size(16.dp))
                Spacer(Modifier.width(6.dp))
                Text("查看本月签到")
            }
        }
        AnimatedVisibility(
            visible = expanded,
            enter = fadeIn(tween(180)) + expandVertically(tween(260)),
            exit = fadeOut(tween(100)) + shrinkVertically(tween(200)),
        ) {
            val baseMonth = remember(monthOffset) {
                Calendar.getInstance().apply {
                    set(Calendar.DAY_OF_MONTH, 1)
                    add(Calendar.MONTH, monthOffset)
                }
            }
            val year = baseMonth.get(Calendar.YEAR)
            val month = baseMonth.get(Calendar.MONTH) + 1
            val firstOffset = (baseMonth.get(Calendar.DAY_OF_WEEK) + 5) % 7
            val days = baseMonth.getActualMaximum(Calendar.DAY_OF_MONTH)
            val rows = (firstOffset + days + 6) / 7
            val monthPrefix = String.format(Locale.CHINA, "%04d-%02d", year, month)
            val monthChecked = history.count { it.date.startsWith(monthPrefix) }

            Row(verticalAlignment = Alignment.CenterVertically) {
                Text(
                    "$year 年 $month 月",
                    style = MaterialTheme.typography.labelMedium,
                    fontWeight = FontWeight.Bold,
                    modifier = Modifier.weight(1f),
                )
                Text(
                    "已签 $monthChecked 天",
                    style = MaterialTheme.typography.labelSmall,
                    color = MaterialTheme.colorScheme.primary,
                )
                IconButton(
                    onClick = { monthOffset -= 1 },
                    modifier = Modifier.size(30.dp),
                ) {
                    Icon(
                        Icons.Outlined.ChevronLeft,
                        contentDescription = "上一月",
                        modifier = Modifier.size(18.dp),
                    )
                }
                IconButton(
                    onClick = { if (monthOffset < 0) monthOffset += 1 },
                    enabled = monthOffset < 0,
                    modifier = Modifier.size(30.dp),
                ) {
                    Icon(
                        Icons.Outlined.ChevronRight,
                        contentDescription = "下一月",
                        modifier = Modifier.size(18.dp),
                    )
                }
                TextButton(onClick = { expanded = false; monthOffset = 0 }) { Text("回到本周") }
            }
            Spacer(Modifier.height(6.dp))
            Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                listOf("一", "二", "三", "四", "五", "六", "日").forEach {
                    Text(
                        it,
                        modifier = Modifier.weight(1f),
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.outline,
                        textAlign = androidx.compose.ui.text.style.TextAlign.Center,
                    )
                }
            }
            Spacer(Modifier.height(4.dp))
            repeat(rows) { row ->
                Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                    repeat(7) { col ->
                        val index = row * 7 + col - firstOffset
                        val dayNumber = index + 1
                        if (index !in 0 until days) {
                            Spacer(Modifier.weight(1f))
                        } else {
                            val date = String.format(Locale.CHINA, "%04d-%02d-%02d", year, month, dayNumber)
                            CheckinCell(
                                dayNumber = dayNumber,
                                checked = date in checked,
                                isToday = date == today,
                                modifier = Modifier.weight(1f),
                            )
                        }
                    }
                }
                Spacer(Modifier.height(4.dp))
            }
        }
    }
}

@Composable
private fun CheckinCell(
    dayNumber: Int,
    checked: Boolean,
    isToday: Boolean,
    modifier: Modifier = Modifier,
) {
    Surface(
        modifier = modifier.height(32.dp),
        shape = RoundedCornerShape(10.dp),
        color = when {
            checked -> MaterialTheme.colorScheme.primary
            isToday -> MaterialTheme.colorScheme.primaryContainer
            else -> MaterialTheme.colorScheme.surfaceContainerHigh
        },
    ) {
        Box(contentAlignment = Alignment.Center) {
            Text(
                dayNumber.toString(),
                style = MaterialTheme.typography.labelSmall,
                color = when {
                    checked -> MaterialTheme.colorScheme.onPrimary
                    isToday -> MaterialTheme.colorScheme.onPrimaryContainer
                    else -> MaterialTheme.colorScheme.onSurfaceVariant
                },
                fontWeight = if (isToday || checked) FontWeight.Bold else FontWeight.Normal,
            )
        }
    }
}

private fun dayString(calendar: Calendar): String = String.format(
    Locale.CHINA,
    "%04d-%02d-%02d",
    calendar.get(Calendar.YEAR),
    calendar.get(Calendar.MONTH) + 1,
    calendar.get(Calendar.DAY_OF_MONTH),
)

@Composable
private fun StatCard(label: String, value: Int, modifier: Modifier = Modifier, onClick: (() -> Unit)? = null) {
    Card(
        modifier = modifier.then(if (onClick != null) Modifier.clickable(onClick = onClick) else Modifier),
        shape = RoundedCornerShape(18.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceContainerLow),
    ) {
        Column(
            modifier = Modifier.fillMaxWidth().padding(vertical = 12.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            Text(
                value.toString(),
                style = MaterialTheme.typography.titleLarge,
                fontWeight = FontWeight.ExtraBold,
            )
            Text(
                label,
                style = MaterialTheme.typography.labelSmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
        }
    }
}

@Composable
private fun QuickAction(
    icon: androidx.compose.ui.graphics.vector.ImageVector,
    title: String,
    subtitle: String,
    onClick: () -> Unit,
) {
    Row(
        modifier = Modifier.fillMaxWidth().clickable(onClick = onClick).padding(16.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Icon(icon, contentDescription = null, tint = MaterialTheme.colorScheme.primary)
        Spacer(Modifier.width(14.dp))
        Column(modifier = Modifier.weight(1f)) {
            Text(title, style = MaterialTheme.typography.bodyLarge, fontWeight = FontWeight.SemiBold)
            Text(
                subtitle,
                style = MaterialTheme.typography.labelSmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
        }
        Icon(
            Icons.Outlined.ChevronRight,
            contentDescription = null,
            tint = MaterialTheme.colorScheme.outline,
        )
    }
}
