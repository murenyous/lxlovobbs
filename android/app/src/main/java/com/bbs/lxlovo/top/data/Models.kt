package com.bbs.lxlovo.top.data

import org.json.JSONArray
import org.json.JSONObject

data class Badge(
    val id: Int,
    val code: String,
    val name: String,
    val type: String,
    val color: String,
)

data class Medal(
    val id: Int = 0,
    val name: String = "",
    val image: String = "",
    val description: String = "",
)

data class User(
    val id: Int = 0,
    val username: String = "",
    val avatarUrl: String = "",
    val bio: String = "",
    val level: Int = 0,
    val levelName: String = "",
    val levelColor: String = "#79747E",
    val levelProgress: Int = 0,
    val exp: Int = 0,
    val toNext: Int = 0,
    val badges: List<Badge> = emptyList(),
    val medals: List<Medal> = emptyList(),
    val moderatorRole: String = "",
    val isAdmin: Boolean = false,
    val email: String = "",
    val emailVerified: Boolean = false,
    val coins: Int = 0,
    val checkinStreak: Int = 0,
    val lastCheckinDate: String? = null,
    val createdAt: String? = null,
    val online: Boolean = false,
    val showOfficialBadge: Boolean = true,
    val notifyComment: Boolean = true,
    val notifyMention: Boolean = true,
    val notifyMessage: Boolean = true,
    val notifySystem: Boolean = true,
    val notifyEmail: Boolean = true,
    val followersCount: Int = 0,
    val followingCount: Int = 0,
    val isFollowing: Boolean = false,
    val canViewFollowing: Boolean = true,
    val canViewFollowers: Boolean = true,
    val showFollowing: Boolean = true,
    val showFollowers: Boolean = true,
    val showFavorites: Boolean = true,
    val vipType: String = "none",
    val vipLabel: String = "",
    val vipActive: Boolean = false,
    val vipColor: String = "",
    val vipNameColor: String = "",
    val vipMultiplier: Int = 1,
    val vipPermanent: Boolean = false,
    val vipRemainingDays: Int = 0,
    val inviteCode: String = "",
    val displayBadgeId: Int = 0,
    val status: String = "active",
    val banReason: String = "",
    val bannedUntil: String? = null,
    val muteReason: String = "",
    val mutedUntil: String? = null,
    val isMuted: Boolean = false,
)

/** 封禁 / 禁言状态，后端字段不固定时按多种命名兼容。 */
data class AccountRestriction(
    val type: String,
    val reason: String = "",
    val until: String? = null,
) {
    val isBan: Boolean get() = type == "ban"
}

data class Post(
    val id: Int,
    val title: String,
    val excerpt: String = "",
    val coverUrl: String = "",
    val boardId: Int = 0,
    val boardName: String = "",
    val boardColor: String = "#4F5BD5",
    val author: User = User(),
    val isPinned: Boolean = false,
    val isFeatured: Boolean = false,
    val isOfficial: Boolean = false,
    val medal: Medal? = null,
    val moderatorRole: String = "",
    val views: Int = 0,
    val likes: Int = 0,
    val favorites: Int = 0,
    val commentCount: Int = 0,
    val aiStatus: String = "none",
    val aiReason: String = "",
    val status: String = "published",
    val createdAt: String? = null,
    val updatedAt: String? = null,
    val contentHtml: String = "",
    val contentText: String = "",
    val liked: Boolean = false,
    val authorLiked: Boolean = false,
    val favorited: Boolean = false,
    val rewardTotal: Int = 0,
    val commentList: List<Comment> = emptyList(),
    val related: List<Post> = emptyList(),
    val canEdit: Boolean = false,
    val canPin: Boolean = false,
    val canFeature: Boolean = false,
    val canModerate: Boolean = false,
)

data class Comment(
    val id: Int,
    val postId: Int,
    val parentId: Int? = null,
    val content: String,
    val isPinned: Boolean = false,
    val likes: Int = 0,
    val liked: Boolean = false,
    val authorLiked: Boolean = false,
    val createdAt: String? = null,
    val replyToUserId: Int? = null,
    val replyToUsername: String? = null,
    val user: User = User(),
    val replies: List<Comment> = emptyList(),
)

data class Board(
    val id: Int,
    val name: String,
    val slug: String = "",
    val description: String = "",
    val icon: String = "",
    val color: String = "#4F5BD5",
    val postCount: Int = 0,
    val latestPost: BoardLatestPost? = null,
    val moderators: List<BoardModerator> = emptyList(),
)

data class BoardLatestPost(
    val id: Int,
    val title: String,
    val createdAt: String?,
)

data class BoardModerator(
    val id: Int,
    val username: String,
    val avatarUrl: String,
    val role: String,
)

data class Carousel(
    val id: Int,
    val title: String,
    val subtitle: String,
    val imageUrl: String,
    val link: String,
)

data class Announcement(
    val id: Int,
    val title: String,
    val content: String,
    val displayMode: String,
)

data class Stats(
    val users: Int = 0,
    val posts: Int = 0,
    val comments: Int = 0,
    val todayPosts: Int = 0,
    val todayCheckins: Int = 0,
    val online: Int = 0,
)

data class HomeData(
    val carousels: List<Carousel>,
    val boards: List<Board>,
    val pinned: List<Post>,
    val latest: List<Post>,
    val hot: List<Post>,
    val featured: List<Post>,
    val random: List<Post>,
    val online: List<User>,
    val announcements: List<Announcement>,
    val stats: Stats,
)

data class PostPage(
    val items: List<Post>,
    val total: Int,
    val page: Int,
    val per: Int,
    val pages: Int,
)

data class UserStats(
    val posts: Int = 0,
    val comments: Int = 0,
    val favorites: Int = 0,
    val likes: Int = 0,
)

data class MeData(
    val user: User,
    val stats: UserStats,
    val recentPosts: List<Post>,
    val checkedInToday: Boolean,
    val checkinRewards: List<CheckinReward>,
    val unreadNotifications: Int,
    val unreadMessages: Int,
    val checkinHistory: List<CheckinRecord> = emptyList(),
    val certifications: List<Badge> = emptyList(),
    val pendingApplications: Int = 0,
    val restrictions: List<AccountRestriction> = emptyList(),
)

data class CheckinRecord(
    val date: String,
    val streak: Int,
    val exp: Int,
    val coins: Int,
)

data class VerifyApplication(
    val id: Int,
    val type: String,
    val status: String,
    val reason: String,
    val proof: String,
    val createdAt: String?,
    val reviewedAt: String?,
)

data class VerifyStatus(
    val certifications: List<Badge>,
    val applications: List<VerifyApplication>,
    val betaEnabled: Boolean = true,
    val betaEligible: Boolean = false,
    val betaOwned: Boolean = false,
)

data class FriendLink(
    val id: Int,
    val name: String,
    val url: String,
    val description: String,
    val tag: String,
)

data class AboutData(
    val siteName: String,
    val aboutContent: String,
    val stats: Stats,
    val online: List<User>,
    val links: List<FriendLink>,
)

data class LegalData(
    val privacy: String,
    val terms: String,
    val disclaimer: String,
    val updatedAt: String,
)

data class UserComment(
    val id: Int,
    val content: String,
    val createdAt: String?,
    val postId: Int,
    val postTitle: String,
)

data class CheckinReward(
    val streakDays: Int,
    val exp: Int,
    val coins: Int,
)

data class AuthResult(
    val token: String,
    val user: User,
    val message: String = "",
)

data class NotificationItem(
    val id: Int,
    val type: String,
    val title: String = "",
    val content: String = "",
    val message: String,
    val link: String,
    val postId: Int? = null,
    val commentId: Int? = null,
    val isRead: Boolean,
    val createdAt: String?,
    val actorName: String?,
    val actorAvatarUrl: String,
    val actorId: Int = 0,
)

data class NotificationPage(
    val items: List<NotificationItem>,
    val total: Int,
    val unread: Int,
    val page: Int,
)

data class MessageItem(
    val id: Int,
    val senderId: Int,
    val content: String,
    val type: String = "text",
    val media: String = "",
    val duration: Int = 0,
    val isRead: Boolean,
    val createdAt: String?,
)

data class Conversation(
    val user: User,
    val lastMessage: String,
    val lastSenderId: Int,
    val lastTime: String?,
    val unread: Int,
)

data class ConversationPage(
    val items: List<Conversation>,
    val totalUnread: Int,
)

data class MessageThread(
    val user: User,
    val items: List<MessageItem>,
)

data class UserPage(
    val user: User,
    val stats: UserStats,
    val posts: List<Post>,
    val comments: List<UserComment> = emptyList(),
    val liked: Boolean = false,
    val likeRemaining: Int = -1,
    val likeTotal: Int = 0,
)

data class RankingEntry(
    val rank: Int,
    val value: Int,
    val user: User,
    val checkedAt: String? = null,
)

data class MembershipPrice(
    val id: Int,
    val label: String,
    val days: Int,
    val price: Int,
)

data class MembershipTier(
    val code: String,
    val name: String,
    val badgeColor: String,
    val nameColor: String,
    val multiplier: Int,
    val prices: List<MembershipPrice>,
)

data class MembershipShopData(
    val coins: Int,
    val membership: MembershipInfo?,
    val tiers: List<MembershipTier>,
)

data class MembershipInfo(
    val active: Boolean,
    val label: String,
    val color: String,
    val nameColor: String,
    val multiplier: Int,
    val remainingDays: Int,
    val permanent: Boolean,
)

data class MarketProduct(
    val id: Int,
    val title: String,
    val description: String,
    val price: Int,
    val stock: Int,
    val image: String,
    val official: Boolean,
    val sellerId: Int,
    val sellerName: String,
    val requiresName: Boolean,
    val requiresPhone: Boolean,
    val requiresAddress: Boolean,
)

data class MarketOrder(
    val id: Int,
    val title: String,
    val image: String,
    val total: Int,
    val quantity: Int,
    val status: String,
    val buyerId: Int,
    val sellerId: Int,
    val createdAt: String,
)

data class ShopData(
    val coins: Int,
    val membership: MembershipInfo?,
    val tiers: List<MembershipTier>,
    val market: List<MarketProduct>,
    val official: List<MarketProduct>,
    val orders: List<MarketOrder>,
)

data class LevelInfo(
    val level: Int,
    val name: String,
    val minExp: Int,
    val maxExp: Int?,
    val color: String,
)

data class InviteInfo(
    val code: String,
    val invitedCount: Int,
    val rewardCoins: Int,
)

/** 个人主页点赞结果（今日剩余 / 总获赞）。 */
data class ProfileLikeResult(
    val active: Boolean,
    val remaining: Int,
    val total: Int,
    val message: String = "",
)

/** 举报提交结果：AI 初审结论 + 是否可申请人工审核。 */
data class ReportOutcome(
    val message: String,
    val aiChecked: Boolean,
    val aiPassed: Boolean,
    val detail: String,
    val canAppeal: Boolean,
    val reportId: Int = 0,
)

data class SearchResult(
    val posts: List<Post>,
    val users: List<User>,
    val boards: List<Board>,
)

data class LikeResult(val active: Boolean, val count: Int)

data class CommentCreated(val comment: Comment, val count: Int)

data class RewardResult(val coins: Int, val rewardTotal: Int)

data class CheckinResult(
    val message: String,
    val user: User,
    val reward: CheckinReward?,
)

class ApiException(message: String, val statusCode: Int = 0) : Exception(message)

internal fun JSONObject.string(key: String, fallback: String = ""): String =
    if (isNull(key)) fallback else optString(key, fallback)

internal fun JSONObject.stringOrNull(key: String): String? =
    if (isNull(key)) null else optString(key).takeIf { it.isNotBlank() }

internal fun JSONObject.array(key: String): JSONArray = optJSONArray(key) ?: JSONArray()

internal fun JSONObject.intAny(vararg keys: String, fallback: Int = 0): Int {
    for (key in keys) {
        if (has(key) && !isNull(key)) return optInt(key, fallback)
    }
    return fallback
}

internal fun JSONObject.stringAny(vararg keys: String, fallback: String = ""): String {
    for (key in keys) {
        if (has(key) && !isNull(key)) {
            val value = optString(key, fallback)
            if (value.isNotBlank()) return value
        }
    }
    return fallback
}

internal fun parseBadges(array: JSONArray): List<Badge> = buildList {
    for (i in 0 until array.length()) {
        val item = array.optJSONObject(i) ?: continue
        add(
            Badge(
                id = item.optInt("id"),
                code = item.string("code"),
                name = item.string("name"),
                type = item.string("type"),
                color = item.string("color", "#4F5BD5"),
            )
        )
    }
}

internal fun parseUser(json: JSONObject?): User {
    if (json == null) return User()
    return User(
        id = json.optInt("id"),
        username = json.string("username"),
        avatarUrl = json.string("avatar_url"),
        bio = json.string("bio"),
        level = json.optInt("level"),
        levelName = json.string("level_name"),
        levelColor = json.string("level_color", "#79747E"),
        levelProgress = json.optInt("level_progress"),
        exp = json.optInt("exp"),
        toNext = json.optInt("to_next"),
        badges = parseBadges(json.array("badges")),
        medals = parseMedals(json.array("medals")),
        moderatorRole = json.string("moderator_role"),
        isAdmin = json.optBoolean("is_admin"),
        email = json.string("email"),
        emailVerified = json.optBoolean("email_verified"),
        coins = json.optInt("coins"),
        checkinStreak = json.optInt("checkin_streak"),
        lastCheckinDate = json.stringOrNull("last_checkin_date"),
        createdAt = json.stringOrNull("created_at"),
        online = json.optBoolean("online"),
        showOfficialBadge = json.optInt("show_official_badge", 1) == 1,
        notifyComment = json.optInt("notify_comment", 1) == 1,
        notifyMention = json.optInt("notify_mention", 1) == 1,
        notifyMessage = json.optInt("notify_message", 1) == 1,
        notifySystem = json.optInt("notify_system", 1) == 1,
        notifyEmail = json.optInt("notify_email", 1) == 1,
        followersCount = json.optInt("followers_count"),
        followingCount = json.optInt("following_count"),
        isFollowing = json.optBoolean("is_following"),
        canViewFollowing = json.optBoolean("can_view_following", true),
        canViewFollowers = json.optBoolean("can_view_followers", true),
        showFollowing = json.optInt("show_following", 1) == 1,
        showFollowers = json.optInt("show_followers", 1) == 1,
        showFavorites = json.optInt("show_favorites", 1) == 1,
        vipType = json.stringAny("vip_type", fallback = "none"),
        vipLabel = json.stringAny("vip_label"),
        vipActive = json.optBoolean("vip_active"),
        vipColor = json.stringAny("vip_color"),
        vipNameColor = json.stringAny("vip_name_color"),
        vipMultiplier = json.optInt("vip_multiplier", 1).coerceAtLeast(1),
        vipPermanent = json.optBoolean("vip_permanent"),
        vipRemainingDays = json.optInt("vip_remaining_days"),
        inviteCode = json.string("invite_code"),
        displayBadgeId = json.optInt("display_badge_id"),
        status = json.stringAny("status", fallback = "active"),
        banReason = json.stringAny("ban_reason", "banned_reason", "ban_message"),
        bannedUntil = json.stringOrNull("banned_until") ?: json.stringOrNull("ban_until"),
        muteReason = json.stringAny("mute_reason", "muted_reason", "mute_message"),
        mutedUntil = json.stringOrNull("muted_until") ?: json.stringOrNull("mute_until"),
        isMuted = json.optBoolean("is_muted") || json.optBoolean("muted") || json.optBoolean("mute"),
    )
}

internal fun parsePost(json: JSONObject): Post {
    val rawComments = json.opt("comments")
    val commentList = if (rawComments is JSONArray) {
        buildList {
            for (i in 0 until rawComments.length()) {
                rawComments.optJSONObject(i)?.let { add(parseComment(it)) }
            }
        }
    } else {
        emptyList()
    }
    val count = when (rawComments) {
        is JSONArray -> json.optInt("comments_count", commentList.size)
        is Number -> rawComments.toInt()
        else -> json.optInt("comments_count")
    }
    val related = buildList {
        val array = json.optJSONArray("related") ?: JSONArray()
        for (i in 0 until array.length()) {
            array.optJSONObject(i)?.let { add(parsePost(it)) }
        }
    }
    return Post(
        id = json.optInt("id"),
        title = json.string("title"),
        excerpt = json.string("excerpt"),
        coverUrl = json.string("cover_url"),
        boardId = json.optInt("board_id"),
        boardName = json.string("board_name"),
        boardColor = json.string("board_color", "#4F5BD5"),
        author = parseUser(json.optJSONObject("author")),
        isPinned = json.optBoolean("is_pinned"),
        isFeatured = json.optBoolean("is_featured"),
        isOfficial = json.optBoolean("is_official"),
        medal = json.optJSONObject("medal")?.let { Medal(it.optInt("id"), it.string("name"), it.string("image"), it.string("description")) },
        moderatorRole = json.string("moderator_role"),
        views = json.optInt("views"),
        likes = json.optInt("likes"),
        favorites = json.optInt("favorites"),
        commentCount = count,
        aiStatus = json.string("ai_status", "none"),
        aiReason = json.string("ai_reason"),
        status = json.string("status", "published"),
        createdAt = json.stringOrNull("created_at"),
        updatedAt = json.stringOrNull("updated_at"),
        contentHtml = json.string("content_html"),
        contentText = json.string("content_text"),
        liked = json.optBoolean("liked"),
        authorLiked = json.optBoolean("author_liked"),
        favorited = json.optBoolean("favorited"),
        rewardTotal = json.optInt("reward_total"),
        commentList = commentList,
        related = related,
        canEdit = json.optBoolean("can_edit"),
        canPin = json.optBoolean("can_pin"),
        canFeature = json.optBoolean("can_feature"),
        canModerate = json.optBoolean("can_moderate") || json.optBoolean("can_pin"),
    )
}

internal fun parseComment(json: JSONObject): Comment {
    val replies = buildList {
        val array = json.optJSONArray("replies") ?: JSONArray()
        for (i in 0 until array.length()) {
            array.optJSONObject(i)?.let { add(parseComment(it)) }
        }
    }
    return Comment(
        id = json.optInt("id"),
        postId = json.optInt("post_id"),
        parentId = if (json.isNull("parent_id")) null else json.optInt("parent_id"),
        content = json.string("content"),
        isPinned = json.optBoolean("is_pinned"),
        likes = json.optInt("likes"),
        liked = json.optBoolean("liked"),
        authorLiked = json.optBoolean("author_liked"),
        createdAt = json.stringOrNull("created_at"),
        replyToUserId = if (json.isNull("reply_to_user_id")) null else json.optInt("reply_to_user_id"),
        replyToUsername = json.stringOrNull("reply_to_username"),
        user = parseUser(json.optJSONObject("user")),
        replies = replies,
    )
}

internal fun parsePostList(array: JSONArray): List<Post> = buildList {
    for (i in 0 until array.length()) {
        array.optJSONObject(i)?.let { add(parsePost(it)) }
    }
}

internal fun parseBoard(json: JSONObject): Board {
    val latest = json.optJSONObject("latest_post")?.let {
        BoardLatestPost(
            id = it.optInt("id"),
            title = it.string("title"),
            createdAt = it.stringOrNull("created_at"),
        )
    }
    val moderators = buildList {
        val array = json.optJSONArray("moderators") ?: JSONArray()
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            add(
                BoardModerator(
                    id = item.optInt("id"),
                    username = item.string("username"),
                    avatarUrl = item.string("avatar_url"),
                    role = item.string("role"),
                )
            )
        }
    }
    return Board(
        id = json.optInt("id"),
        name = json.string("name"),
        slug = json.string("slug"),
        description = json.string("description"),
        icon = json.string("icon"),
        color = json.string("color", "#4F5BD5"),
        postCount = json.optInt("post_count"),
        latestPost = latest,
        moderators = moderators,
    )
}

internal fun parseBoards(array: JSONArray): List<Board> = buildList {
    for (i in 0 until array.length()) {
        array.optJSONObject(i)?.let { add(parseBoard(it)) }
    }
}

internal fun parseStats(json: JSONObject?): Stats {
    if (json == null) return Stats()
    return Stats(
        users = json.optInt("users"),
        posts = json.optInt("posts"),
        comments = json.optInt("comments"),
        todayPosts = json.optInt("today_posts"),
        todayCheckins = json.optInt("today_checkins"),
        online = json.optInt("online"),
    )
}

internal fun parseUserStats(json: JSONObject?): UserStats {
    if (json == null) return UserStats()
    return UserStats(
        posts = json.optInt("posts"),
        comments = json.optInt("comments"),
        favorites = json.optInt("favorites"),
        likes = json.optInt("likes"),
    )
}

internal fun parseHome(json: JSONObject): HomeData {
    val carousels = buildList {
        val array = json.array("carousels")
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            add(
                Carousel(
                    id = item.optInt("id"),
                    title = item.string("title"),
                    subtitle = item.string("subtitle"),
                    imageUrl = item.string("image_url"),
                    link = item.string("link"),
                )
            )
        }
    }
    val online = buildList {
        val array = json.array("online")
        for (i in 0 until array.length()) {
            array.optJSONObject(i)?.let { add(parseUser(it)) }
        }
    }
    val announcements = buildList {
        val array = json.array("announcements")
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            add(
                Announcement(
                    id = item.optInt("id"),
                    title = item.string("title"),
                    content = item.string("content"),
                    displayMode = item.string("display_mode"),
                )
            )
        }
    }
    return HomeData(
        carousels = carousels,
        boards = parseBoards(json.array("boards")),
        pinned = parsePostList(json.array("pinned")),
        latest = parsePostList(json.array("latest")),
        hot = parsePostList(json.array("hot")),
        featured = parsePostList(json.array("featured")),
        random = parsePostList(json.array("random")),
        online = online,
        announcements = announcements,
        stats = parseStats(json.optJSONObject("stats")),
    )
}

internal fun parsePostPage(json: JSONObject): PostPage = PostPage(
    items = parsePostList(json.array("items")),
    total = json.optInt("total"),
    page = json.optInt("page", 1),
    per = json.optInt("per", 15),
    pages = json.optInt("pages", 1),
)

internal fun parseMe(json: JSONObject): MeData {
    val rewards = buildList {
        val array = json.array("checkin_rewards")
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            add(
                CheckinReward(
                    streakDays = item.optInt("streak_days"),
                    exp = item.optInt("exp"),
                    coins = item.optInt("coins"),
                )
            )
        }
    }
    val checkinHistory = buildList {
        val array = json.array("checkin_history")
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            add(
                CheckinRecord(
                    date = item.string("date"),
                    streak = item.optInt("streak"),
                    exp = item.optInt("exp"),
                    coins = item.optInt("coins"),
                )
            )
        }
    }
    return MeData(
        user = parseUser(json.optJSONObject("user")),
        stats = parseUserStats(json.optJSONObject("stats")),
        recentPosts = parsePostList(json.array("recent_posts")),
        checkedInToday = json.optBoolean("checked_in_today"),
        checkinRewards = rewards,
        unreadNotifications = json.optInt("unread_notifications"),
        unreadMessages = json.optInt("unread_messages"),
        checkinHistory = checkinHistory,
        certifications = parseBadges(json.array("certifications")),
        pendingApplications = json.optInt("pending_applications"),
        restrictions = parseRestrictions(json),
    )
}

/** 从 /me 响应中兼容多种封禁、禁言字段命名。 */
internal fun parseRestrictions(json: JSONObject): List<AccountRestriction> {
    val user = json.optJSONObject("user")
    val result = mutableListOf<AccountRestriction>()

    fun append(type: String, node: JSONObject?) {
        val enabled = when (node) {
            null -> false
            else -> when {
                node.has("active") -> node.optBoolean("active")
                node.has("enabled") -> node.optBoolean("enabled")
                node.has("is_banned") -> node.optBoolean("is_banned")
                else -> node.length() > 0
            }
        }
        if (!enabled) return
        result.add(
            AccountRestriction(
                type = type,
                reason = node?.stringAny("reason", "message", "ban_reason", "mute_reason").orEmpty(),
                until = node?.stringOrNull("until")
                    ?: node?.stringOrNull("banned_until")
                    ?: node?.stringOrNull("muted_until")
                    ?: node?.stringOrNull("expires_at"),
            )
        )
    }

    append("ban", json.optJSONObject("ban"))
    append("mute", json.optJSONObject("mute"))

    val status = user?.stringAny("status", fallback = "active") ?: "active"
    if (status == "banned" && result.none { it.isBan }) {
        result.add(
            AccountRestriction(
                type = "ban",
                reason = user?.stringAny("ban_reason", "banned_reason", "ban_message").orEmpty(),
                until = user?.stringOrNull("banned_until") ?: user?.stringOrNull("ban_until"),
            )
        )
    }
    val muted = user?.let {
        it.optBoolean("is_muted") || it.optBoolean("muted") || it.optBoolean("mute")
    } ?: false
    if (muted && result.none { !it.isBan }) {
        result.add(
            AccountRestriction(
                type = "mute",
                reason = user?.stringAny("mute_reason", "muted_reason", "mute_message").orEmpty(),
                until = user?.stringOrNull("muted_until") ?: user?.stringOrNull("mute_until"),
            )
        )
    }
    return result
}

internal fun parseNotifications(json: JSONObject): NotificationPage {
    val items = buildList {
        val array = json.array("items")
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            add(
                NotificationItem(
                    id = item.optInt("id"),
                    type = item.string("type"),
                    title = item.string("title"),
                    content = item.string("content"),
                    message = item.string("message"),
                    link = item.string("link"),
                    postId = if (item.isNull("post_id")) null else item.optInt("post_id"),
                    commentId = if (item.isNull("comment_id")) null else item.optInt("comment_id"),
                    isRead = item.optBoolean("is_read"),
                    createdAt = item.stringOrNull("created_at"),
                    actorName = item.stringOrNull("actor_name"),
                    actorAvatarUrl = item.string("actor_avatar_url"),
                    actorId = item.optInt("actor_id"),
                )
            )
        }
    }
    return NotificationPage(
        items = items,
        total = json.optInt("total"),
        unread = json.optInt("unread"),
        page = json.optInt("page", 1),
    )
}

internal fun parseConversations(json: JSONObject): ConversationPage {
    val items = buildList {
        val array = json.array("items")
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            add(
                Conversation(
                    user = parseUser(item.optJSONObject("user")),
                    lastMessage = item.string("last_message"),
                    lastSenderId = item.optInt("last_sender_id"),
                    lastTime = item.stringOrNull("last_time"),
                    unread = item.optInt("unread"),
                )
            )
        }
    }
    return ConversationPage(items, json.optInt("total_unread"))
}

internal fun parseThread(json: JSONObject): MessageThread {
    val items = buildList {
        val array = json.array("items")
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            add(
                MessageItem(
                    id = item.optInt("id"),
                    senderId = item.optInt("sender_id"),
                    content = item.string("content"),
                    type = item.string("type", "text"),
                    media = item.string("media"),
                    duration = item.optInt("duration"),
                    isRead = item.optBoolean("is_read"),
                    createdAt = item.stringOrNull("created_at"),
                )
            )
        }
    }
    return MessageThread(parseUser(json.optJSONObject("user")), items)
}

internal fun parseMessage(json: JSONObject): MessageItem = MessageItem(
    id = json.optInt("id"),
    senderId = json.optInt("sender_id"),
    content = json.string("content"),
    isRead = json.optBoolean("is_read"),
    createdAt = json.stringOrNull("created_at"),
)

internal fun parseMarketShop(json: JSONObject): ShopData {
    fun products(key: String): List<MarketProduct> {
        val array = json.optJSONArray(key) ?: return emptyList()
        return buildList {
            for (i in 0 until array.length()) {
                val item = array.optJSONObject(i) ?: continue
                add(
                    MarketProduct(
                        id = item.optInt("id"),
                        title = item.string("title"),
                        description = item.string("description"),
                        price = item.optInt("price"),
                        stock = item.optInt("stock"),
                        image = item.string("image"),
                        official = item.optInt("official") == 1,
                        sellerId = item.optInt("seller_id"),
                        sellerName = item.string("seller_name"),
                        requiresName = item.optInt("requires_name") == 1,
                        requiresPhone = item.optInt("requires_phone") == 1,
                        requiresAddress = item.optInt("requires_address") == 1,
                    )
                )
            }
        }
    }
    val orderArray = json.optJSONArray("orders") ?: JSONArray()
    val orders = buildList {
        for (i in 0 until orderArray.length()) {
            val item = orderArray.optJSONObject(i) ?: continue
            add(
                MarketOrder(
                    id = item.optInt("id"),
                    title = item.string("title"),
                    image = item.string("image"),
                    total = item.optInt("total"),
                    quantity = item.optInt("quantity", 1),
                    status = item.string("status"),
                    buyerId = item.optInt("buyer_id"),
                    sellerId = item.optInt("seller_id"),
                    createdAt = item.string("created_at"),
                )
            )
        }
    }
    return ShopData(
        coins = json.optInt("coins"),
        membership = parseMembershipInfo(json.optJSONObject("membership")),
        tiers = parseMembershipTiers(json),
        market = products("market"),
        official = products("official"),
        orders = orders,
    )
}

internal fun parseMembershipTiers(json: JSONObject): List<MembershipTier> {
    val tiers = buildList {
        val array = json.optJSONArray("tiers") ?: json.optJSONArray("items") ?: return@buildList
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            val prices = buildList {
                val priceArray = item.optJSONArray("prices") ?: JSONArray()
                for (j in 0 until priceArray.length()) {
                    val price = priceArray.optJSONObject(j) ?: continue
                    add(MembershipPrice(price.optInt("id"), price.string("label"), price.optInt("days"), price.optInt("price")))
                }
            }
            add(
                MembershipTier(
                    code = item.string("code"),
                    name = item.string("name"),
                    badgeColor = item.string("badge_color", "#C62828"),
                    nameColor = item.string("name_color", "#C62828"),
                    multiplier = item.optInt("multiplier", 1).coerceAtLeast(1),
                    prices = prices,
                )
            )
        }
    }
    return tiers
}

internal fun parseMembershipInfo(obj: JSONObject?): MembershipInfo? {
    if (obj == null) return null
    return MembershipInfo(
        active = obj.optBoolean("active"),
        label = obj.string("label"),
        color = obj.string("color"),
        nameColor = obj.string("name_color"),
        multiplier = obj.optInt("multiplier", 1),
        remainingDays = obj.optInt("remaining_days"),
        permanent = obj.optBoolean("permanent"),
    )
}

internal fun parseMembershipShop(json: JSONObject): MembershipShopData {
    val tiers = buildList {
        val array = json.array("items")
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            val prices = buildList {
                val priceArray = item.array("prices")
                for (j in 0 until priceArray.length()) {
                    val price = priceArray.optJSONObject(j) ?: continue
                    add(
                        MembershipPrice(
                            id = price.optInt("id"),
                            label = price.string("label"),
                            days = price.optInt("days"),
                            price = price.optInt("price"),
                        )
                    )
                }
            }
            add(
                MembershipTier(
                    code = item.string("code"),
                    name = item.string("name"),
                    badgeColor = item.string("badge_color", "#C62828"),
                    nameColor = item.string("name_color", "#C62828"),
                    multiplier = item.optInt("multiplier", 1).coerceAtLeast(1),
                    prices = prices,
                )
            )
        }
    }
    val membershipObj = json.optJSONObject("membership")
    val membership = membershipObj?.let {
        MembershipInfo(
            active = it.optBoolean("active"),
            label = it.string("label"),
            color = it.string("color"),
            nameColor = it.string("name_color"),
            multiplier = it.optInt("multiplier", 1),
            remainingDays = it.optInt("remaining_days"),
            permanent = it.optBoolean("permanent"),
        )
    }
    return MembershipShopData(
        coins = json.optInt("coins"),
        membership = membership,
        tiers = tiers,
    )
}

internal fun parseInvite(json: JSONObject): InviteInfo =
    InviteInfo(
        code = json.string("invite_code"),
        invitedCount = json.optInt("invited_count"),
        rewardCoins = json.optInt("reward_coins"),
    )

internal fun parseLevels(json: JSONObject): List<LevelInfo> {
    val array = json.optJSONArray("items") ?: return emptyList()
    return buildList {
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            add(
                LevelInfo(
                    level = item.optInt("level"),
                    name = item.string("name"),
                    minExp = item.optInt("min_exp"),
                    maxExp = if (item.isNull("max_exp")) null else item.optInt("max_exp"),
                    color = item.string("color", "#6750A4"),
                )
            )
        }
    }
}

internal fun parseRanking(json: JSONObject): List<RankingEntry> {
    val array = json.array("items")
    return buildList {
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            add(
                RankingEntry(
                    rank = item.optInt("rank", i + 1),
                    value = item.optInt("value"),
                    user = parseUser(item),
                    checkedAt = item.stringOrNull("checked_at"),
                )
            )
        }
    }
}

internal fun parseUserPage(json: JSONObject): UserPage {
    val comments = buildList {
        val array = json.array("comments")
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            add(
                UserComment(
                    id = item.optInt("id"),
                    content = item.string("content"),
                    createdAt = item.stringOrNull("created_at"),
                    postId = item.optInt("post_id"),
                    postTitle = item.string("post_title"),
                )
            )
        }
    }
    val profileLike = json.optJSONObject("user")?.optJSONObject("profile_like")
    val profileLikeTotal = json.optJSONObject("user")?.intAny(
        "profile_likes_total",
        "likes_total",
        "profile_likes",
        fallback = 0,
    ) ?: 0
    return UserPage(
        user = parseUser(json.optJSONObject("user")),
        stats = parseUserStats(json.optJSONObject("stats")),
        posts = parsePostList(json.array("posts")),
        comments = comments,
        liked = (profileLike?.optInt("liked_count", 0) ?: 0) > 0
            || (json.optBoolean("liked") || json.optBoolean("is_liked")),
        likeRemaining = profileLike?.intAny(
            "today_remaining",
            "remaining",
            "like_remaining",
            fallback = -1,
        ) ?: json.intAny(
            "today_remaining",
            "like_remaining",
            "remaining_likes",
            "remaining",
            fallback = -1,
        ),
        likeTotal = profileLike?.intAny(
            "total_likes",
            "total",
            "likes",
            fallback = profileLikeTotal,
        ) ?: json.intAny(
            "likes_total",
            "like_total",
            "total_likes",
            fallback = profileLikeTotal,
        ),
    )
}

internal fun parseVerifyStatus(json: JSONObject): VerifyStatus {
    val applications = buildList {
        val array = json.array("applications")
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            add(
                VerifyApplication(
                    id = item.optInt("id"),
                    type = item.string("type"),
                    status = item.string("status"),
                    reason = item.string("reason"),
                    proof = item.string("proof"),
                    createdAt = item.stringOrNull("created_at"),
                    reviewedAt = item.stringOrNull("reviewed_at"),
                )
            )
        }
    }
    return VerifyStatus(
        certifications = parseBadges(json.array("certifications")),
        applications = applications,
        betaEnabled = json.optBoolean("beta_enabled", true),
        betaEligible = json.optBoolean("beta_eligible"),
        betaOwned = json.optBoolean("beta_owned"),
    )
}

internal fun parseAbout(json: JSONObject): AboutData {
    val online = buildList {
        val array = json.array("online")
        for (i in 0 until array.length()) {
            array.optJSONObject(i)?.let { add(parseUser(it)) }
        }
    }
    val links = buildList {
        val array = json.array("links")
        for (i in 0 until array.length()) {
            val item = array.optJSONObject(i) ?: continue
            add(
                FriendLink(
                    id = item.optInt("id"),
                    name = item.string("name"),
                    url = item.string("url"),
                    description = item.string("description"),
                    tag = item.string("tag"),
                )
            )
        }
    }
    return AboutData(
        siteName = json.string("site_name", "lxlovo"),
        aboutContent = json.string("about_content"),
        stats = parseStats(json.optJSONObject("stats")),
        online = online,
        links = links,
    )
}

internal fun parseSearch(json: JSONObject): SearchResult {
    val users = buildList {
        val array = json.array("users")
        for (i in 0 until array.length()) {
            array.optJSONObject(i)?.let { add(parseUser(it)) }
        }
    }
    return SearchResult(
        posts = parsePostList(json.array("posts")),
        users = users,
        boards = parseBoards(json.array("boards")),
    )
}

internal fun parseProfileLike(json: JSONObject): ProfileLikeResult = ProfileLikeResult(
    active = json.optBoolean("liked", json.optBoolean("active", true)),
    remaining = json.intAny(
        "today_remaining",
        "remaining",
        "remaining_today",
        "left",
        fallback = -1,
    ),
    total = json.intAny(
        "total",
        "count",
        "likes",
        "likes_total",
        "liked_total",
        fallback = 0,
    ),
    message = json.string("message"),
)

internal fun parseReportOutcome(json: JSONObject): ReportOutcome {
    val ai = json.optJSONObject("ai") ?: json.optJSONObject("ai_check")
    val passed = when {
        json.has("ai_passed") -> json.optBoolean("ai_passed")
        json.has("passed") -> json.optBoolean("passed")
        ai != null && ai.has("passed") -> ai.optBoolean("passed")
        ai != null && ai.has("approved") -> ai.optBoolean("approved")
        json.has("ai_status") -> json.optString("ai_status").lowercase() !in setOf("rejected", "blocked", "failed")
        else -> true
    }
    return ReportOutcome(
        message = json.string("message"),
        aiChecked = json.optBoolean("ai_checked", ai != null || json.has("ai_status")),
        aiPassed = passed,
        detail = json.stringAny("ai_reason", "reason", "detail").ifBlank {
            ai?.stringAny("reason", "detail", "message").orEmpty()
        },
        canAppeal = json.optBoolean("can_appeal", !passed),
        reportId = json.optInt("report_id", json.optInt("id")),
    )
}

internal fun parseMedals(array: org.json.JSONArray): List<Medal> = buildList {
    for (i in 0 until array.length()) {
        val item = array.optJSONObject(i) ?: continue
        add(Medal(item.optInt("id"), item.string("name"), item.string("image"), item.string("description")))
    }
}


data class RelationPartner(val id: Int = 0, val username: String = "", val avatarUrl: String = "")
data class RelationData(
    val active: Boolean = false,
    val pending: Boolean = false,
    val requestedByMe: Boolean = false,
    val partner: RelationPartner? = null,
    val closeness: Int = 0,
    val level: Int = 0,
    val nextNeed: Int = 0,
    val tokens: Int = 0,
    val price: Int = 520,
    val boostPrice: Int = 10,
    val boostAmount: Int = 10,
)

internal fun parseRelation(json: org.json.JSONObject): RelationData {
    val partner = json.optJSONObject("partner")
    return RelationData(
        active = json.optBoolean("active"),
        pending = json.optBoolean("pending"),
        requestedByMe = json.optBoolean("requested_by_me"),
        partner = partner?.let { RelationPartner(it.optInt("id"), it.string("username"), it.string("avatar_url")) },
        closeness = json.optInt("closeness"),
        level = json.optInt("level"),
        nextNeed = json.optInt("next_need"),
        tokens = json.optInt("tokens"),
        price = json.optInt("price", 520),
        boostPrice = json.optInt("boost_price", 10),
        boostAmount = json.optInt("boost_amount", 10),
    )
}


data class GameRank(val rank: Int = 0, val username: String = "", val avatarUrl: String = "", val value: Int = 0)
data class GameResult(val message: String = "", val roll: Int = 0, val win: Boolean = false, val profit: Int = 0, val coins: Int = 0)


data class GameHistoryItem(val game: String = "", val bet: Int = 0, val choice: String = "", val roll: Int = 0, val win: Boolean = false, val profit: Int = 0, val createdAt: String? = null)
data class ForgeState(val coins: Int = 0, val active: Boolean = false, val pot: Int = 0, val forges: Int = 0, val message: String = "")


data class StoreApp(val id: Int=0, val name: String="", val icon: String="", val summary: String="", val category: String="", val size: String="", val downloads: Int=0, val featured: Boolean=false, val rating: Double=0.0, val authorName: String="", val authorId: Int=0)
data class StoreVersion(val id: Int=0, val version: String="", val channel: String="", val size: String="", val url: String="", val changelog: String="")
data class StoreReview(val id: Int=0, val rating: Int=0, val content: String="", val username: String="", val avatarUrl: String="")
data class StoreDetail(val app: StoreApp=StoreApp(), val description: String="", val favorited: Boolean=false, val canManage: Boolean=false, val versions: List<StoreVersion> = emptyList(), val reviews: List<StoreReview> = emptyList(), val screenshots: List<String> = emptyList())
