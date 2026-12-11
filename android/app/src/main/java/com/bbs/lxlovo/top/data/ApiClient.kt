package com.bbs.lxlovo.top.data

import android.content.Context
import android.net.Uri
import com.bbs.lxlovo.top.BuildConfig
import java.util.concurrent.TimeUnit
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import okhttp3.FormBody
import okhttp3.HttpUrl.Companion.toHttpUrl
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.MultipartBody
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.RequestBody.Companion.toRequestBody
import org.json.JSONObject

class ApiClient(context: Context) {
    private val appContext = context.applicationContext
    private val prefs = AppPrefs(appContext)
    private val client = OkHttpClient.Builder()
        .connectTimeout(15, TimeUnit.SECONDS)
        .readTimeout(25, TimeUnit.SECONDS)
        .callTimeout(35, TimeUnit.SECONDS)
        .build()

    suspend fun resetSend(email: String): String =
        call("auth.reset.send", mapOf("email" to email), post = true).string("message")
    suspend fun resetPassword(email: String, code: String, password: String): String =
        call("auth.reset", mapOf("email" to email, "code" to code, "password" to password), post = true).string("message")

    suspend fun login(login: String, password: String): AuthResult {
        val json = call(
            "auth.login",
            mapOf("login" to login, "password" to password, "device" to "lxlovo Android"),
            post = true,
        )
        val token = json.string("token")
        if (token.isBlank()) throw ApiException("登录响应异常。")
        prefs.authToken = token
        return AuthResult(token, parseUser(json.optJSONObject("user")), json.string("message"))
    }

    suspend fun register(
        username: String,
        email: String,
        password: String,
        passwordConfirm: String,
        agreeTerms: Boolean = true,
        inviteCode: String = "",
    ): AuthResult {
        val json = call(
            "auth.register",
            mapOf(
                "username" to username,
                "email" to email,
                "password" to password,
                "password_confirm" to passwordConfirm,
                "agree_terms" to boolValue(agreeTerms),
                "invite_code" to inviteCode,
                "device" to "lxlovo Android",
            ),
            post = true,
        )
        val token = json.string("token")
        if (token.isBlank()) throw ApiException("注册响应异常。")
        prefs.authToken = token
        return AuthResult(token, parseUser(json.optJSONObject("user")), json.string("message"))
    }

    suspend fun logout() {
        try {
            call("auth.logout", emptyMap(), post = true)
        } finally {
            prefs.clearAuth()
        }
    }

    suspend fun me(): MeData = parseMe(call("me"))

    suspend fun home(): HomeData = parseHome(call("home"))

    suspend fun posts(
        page: Int = 1,
        boardId: Int? = null,
        sort: String = "latest",
        query: String = "",
    ): PostPage {
        val params = mutableMapOf(
            "page" to page.toString(),
            "per" to "15",
            "sort" to sort,
        )
        if (boardId != null && boardId > 0) params["board"] = boardId.toString()
        if (query.isNotBlank()) params["q"] = query
        return parsePostPage(call("posts", params))
    }

    suspend fun post(id: Int): Post =
        parsePost(call("post", mapOf("id" to id.toString())).getJSONObject("post"))

    suspend fun likePost(id: Int): LikeResult {
        val json = call("post.like", mapOf("post_id" to id.toString()), post = true)
        return LikeResult(json.optBoolean("liked"), json.optInt("count"))
    }

    suspend fun favoritePost(id: Int): LikeResult {
        val json = call("post.favorite", mapOf("post_id" to id.toString()), post = true)
        return LikeResult(json.optBoolean("favorited"), json.optInt("count"))
    }

    suspend fun rewardPost(id: Int, amount: Int): RewardResult {
        val json = call(
            "post.reward",
            mapOf("post_id" to id.toString(), "amount" to amount.toString()),
            post = true,
        )
        return RewardResult(json.optInt("coins"), json.optInt("reward_total"))
    }

    suspend fun createComment(postId: Int, content: String, parentId: Int? = null): CommentCreated {
        val params = mutableMapOf("post_id" to postId.toString(), "content" to content)
        if (parentId != null) params["parent_id"] = parentId.toString()
        val json = call("comment.create", params, post = true)
        return CommentCreated(
            parseComment(json.getJSONObject("comment")),
            json.optInt("comments_count"),
        )
    }

    suspend fun likeComment(id: Int): LikeResult {
        val json = call("comment.like", mapOf("comment_id" to id.toString()), post = true)
        return LikeResult(json.optBoolean("liked"), json.optInt("count"))
    }

    suspend fun checkin(): CheckinResult {
        val json = call("checkin", emptyMap(), post = true)
        val reward = json.optJSONObject("reward")?.let {
            CheckinReward(it.optInt("streak_days"), it.optInt("exp"), it.optInt("coins"))
        }
        return CheckinResult(json.string("message"), parseUser(json.optJSONObject("user")), reward)
    }

    suspend fun createPost(
        title: String,
        boardId: Int,
        content: String,
        contentHtml: String = "",
        cover: String = "",
    ): Int {
        val params = mutableMapOf(
            "title" to title,
            "board_id" to boardId.toString(),
            "content" to content,
        )
        if (contentHtml.isNotBlank()) params["content_html"] = contentHtml
        if (cover.isNotBlank()) params["cover"] = cover
        val json = call("post.create", params, post = true)
        return json.optInt("post_id")
    }

    suspend fun notifications(page: Int = 1): NotificationPage =
        parseNotifications(call("notifications", mapOf("page" to page.toString())))

    suspend fun markNotificationsRead() {
        call("notifications.read", emptyMap(), post = true)
    }

    suspend fun conversations(): ConversationPage = parseConversations(call("messages.conversations"))

    suspend fun thread(userId: Int): MessageThread =
        parseThread(call("messages.thread", mapOf("user_id" to userId.toString())))

    data class RemoteIcon(val id: Int, val name: String, val image: String, val alias: String)
    suspend fun appIcons(): List<RemoteIcon> {
        val json = call("app.icons")
        val arr = json.optJSONArray("items") ?: return emptyList()
        return buildList {
            for (i in 0 until arr.length()) {
                val item = arr.optJSONObject(i) ?: continue
                add(RemoteIcon(item.optInt("id"), item.optString("name"), item.optString("image"), item.optString("alias")))
            }
        }
    }

    suspend fun gameHistory(): Pair<Int, List<GameHistoryItem>> {
        val json = call("game.history")
        val arr = json.optJSONArray("items") ?: org.json.JSONArray()
        val items = buildList {
            for (i in 0 until arr.length()) {
                val item = arr.optJSONObject(i) ?: continue
                add(GameHistoryItem(item.string("game"), item.optInt("bet"), item.string("choice"), item.optInt("roll"), item.optBoolean("win"), item.optInt("profit"), item.stringOrNull("created_at")))
            }
        }
        return json.optInt("coins") to items
    }
    suspend fun forgeStatus(): ForgeState {
        val j = call("game.forge.status")
        return ForgeState(j.optInt("coins"), j.optBoolean("active"), j.optInt("pot"), j.optInt("forges"))
    }
    suspend fun forgeStart(): ForgeState {
        val j = call("game.forge.start", emptyMap(), post = true)
        return ForgeState(j.optInt("coins"), true, 100, 0, j.string("message"))
    }
    suspend fun forgeAction(): ForgeState {
        val j = call("game.forge.action", emptyMap(), post = true)
        return ForgeState(j.optInt("coins"), j.optBoolean("active"), j.optInt("pot"), j.optInt("forges"), j.string("message"))
    }
    suspend fun forgeCashout(): ForgeState {
        val j = call("game.forge.cashout", emptyMap(), post = true)
        return ForgeState(j.optInt("coins"), false, j.optInt("pot"), 0, j.string("message"))
    }

    suspend fun storeApps(sort: String, category: String = ""): List<StoreApp> {
        val j = call("apps.list", mapOf("sort" to sort, "category" to category))
        val arr = j.optJSONArray("items") ?: return emptyList()
        return buildList {
            for (i in 0 until arr.length()) {
                val o = arr.optJSONObject(i) ?: continue
                val author = o.optJSONObject("author")
                add(StoreApp(o.optInt("id"), o.string("name"), o.string("icon"), o.string("summary"), o.string("category"), o.string("size"), o.optInt("downloads"), o.optBoolean("featured"), o.optDouble("rating"), author?.optString("username").orEmpty(), author?.optInt("id") ?: 0))
            }
        }
    }
    suspend fun storeApp(id: Int): StoreDetail {
        val j = call("app.detail", mapOf("id" to id.toString())).getJSONObject("app")
        val author = j.optJSONObject("author")
        val app = StoreApp(j.optInt("id"), j.string("name"), j.string("icon"), j.string("summary"), j.string("category"), j.string("size"), j.optInt("downloads"), j.optBoolean("featured"), j.optDouble("rating"), author?.optString("username").orEmpty(), author?.optInt("id") ?: 0)
        val versions = buildList { val a=j.optJSONArray("versions") ?: org.json.JSONArray(); for(i in 0 until a.length()){ val o=a.optJSONObject(i)?:continue; add(StoreVersion(o.optInt("id"),o.string("version"),o.string("channel"),o.string("size"),o.string("url"),o.string("changelog"))) } }
        val reviews = buildList { val a=j.optJSONArray("reviews") ?: org.json.JSONArray(); for(i in 0 until a.length()){ val o=a.optJSONObject(i)?:continue; add(StoreReview(o.optInt("id"),o.optInt("rating"),o.string("content"),o.string("username"),o.string("avatar_url"))) } }
        val shots = buildList { val a=j.optJSONArray("screenshots") ?: org.json.JSONArray(); for(i in 0 until a.length()) add(a.optString(i)) }
        return StoreDetail(app, j.string("description"), j.optBoolean("favorited"), j.optBoolean("can_manage"), versions, reviews, shots)
    }
    suspend fun createApp(name: String, icon: String, summary: String, description: String, version: String, channel: String, url: String, size: String, changelog: String, screenshots: String = ""): String =
        call("app.create", mapOf("name" to name, "icon" to icon, "summary" to summary, "description" to description, "version" to version, "channel" to channel, "url" to url, "size" to size, "changelog" to changelog, "screenshots" to screenshots), post = true).string("message")

    suspend fun lanzouLogin(account: String, password: String): String =
        call("lanzou.login", mapOf("account" to account, "password" to password), post = true).string("message")
    suspend fun lanzouUpload(uri: android.net.Uri): String =
        uploadFile("lanzou.upload", "apk", uri).string("url")

    suspend fun saveLanzou(account: String, password: String, cookie: String, share: String): String =
        call("lanzou.save", mapOf("account" to account, "password" to password, "cookie" to cookie, "share_url" to share), post = true).string("message")

    suspend fun storeReport(appId: Int, reason: String): String =
        call("app.report", mapOf("app_id" to appId.toString(), "reason" to reason), post = true).string("message")
    suspend fun storeRemove(appId: Int): String =
        call("app.remove", mapOf("id" to appId.toString()), post = true).string("message")
    suspend fun storeUpdate(appId: Int, name: String, summary: String, description: String, icon: String, screenshots: String, version: String = "", channel: String = "官方版", url: String = "", size: String = "", changelog: String = ""): String =
        call("app.update", mapOf("id" to appId.toString(), "name" to name, "summary" to summary, "description" to description, "icon" to icon, "screenshots" to screenshots, "version" to version, "channel" to channel, "url" to url, "size" to size, "changelog" to changelog), post = true).string("message")
    suspend fun storeMyApps(): List<StoreApp> {
        val arr = call("apps.my").optJSONArray("items") ?: return emptyList()
        return buildList { for (i in 0 until arr.length()) { val o = arr.optJSONObject(i) ?: continue; add(StoreApp(o.optInt("id"), o.string("name"), o.string("icon"), o.string("summary"), "", "", o.optInt("downloads"))) } }
    }
    suspend fun storeUserApps(userId: Int): List<StoreApp> {
        val arr = call("apps.user", mapOf("user_id" to userId.toString())).optJSONArray("items") ?: return emptyList()
        return buildList { for (i in 0 until arr.length()) { val o = arr.optJSONObject(i) ?: continue; add(StoreApp(o.optInt("id"), o.string("name"), o.string("icon"), o.string("summary"), "", "", o.optInt("downloads"))) } }
    }

    suspend fun storeDownload(id: Int): Pair<String, Int> {
        val j = call("app.download", mapOf("id" to id.toString()))
        return j.string("url") to j.optInt("downloads")
    }

    suspend fun uploadApk(uri: android.net.Uri): Pair<String, String> {
        val j = uploadFile("upload.apk", "apk", uri)
        return j.string("url") to j.string("size")
    }

    suspend fun storeReview(appId: Int, rating: Int, content: String): String =
        call("app.review", mapOf("app_id" to appId.toString(), "rating" to rating.toString(), "content" to content), post = true).string("message")
    suspend fun storeFavorite(appId: Int): Boolean =
        call("app.favorite", mapOf("app_id" to appId.toString()), post = true).optBoolean("favorited")

    suspend fun playGuess(bet: Int, choice: String): GameResult {
        val json = call("game.play", mapOf("bet" to bet.toString(), "choice" to choice), post = true)
        return GameResult(json.string("message"), json.optInt("roll"), json.optBoolean("win"), json.optInt("profit"), json.optInt("coins"))
    }
    suspend fun gameLeaderboard(type: String): List<GameRank> {
        val json = call("game.leaderboard", mapOf("type" to type))
        val arr = json.optJSONArray("items") ?: return emptyList()
        return buildList {
            for (i in 0 until arr.length()) {
                val item = arr.optJSONObject(i) ?: continue
                val user = item.optJSONObject("user")
                add(GameRank(item.optInt("rank"), user?.optString("username").orEmpty(), user?.optString("avatar_url").orEmpty(), item.optInt("value")))
            }
        }
    }

    suspend fun relationStatus(): RelationData = parseRelation(call("relation.status"))
    suspend fun buyRelationItem(): String = call("relation.buy", emptyMap(), post = true).string("message")
    suspend fun requestRelation(target: String): String =
        call("relation.request", mapOf("target" to target), post = true).string("message")
    suspend fun respondRelation(accept: Boolean): String =
        call("relation.respond", mapOf("accept" to if (accept) "1" else "0"), post = true).string("message")
    suspend fun boostRelation(): RelationData = parseRelation(call("relation.boost", emptyMap(), post = true))

    suspend fun medalsMine(): List<Medal> {
        val json = call("medals.mine")
        val arr = json.optJSONArray("items") ?: return emptyList()
        return parseMedals(arr)
    }

    suspend fun useAppIcon(iconId: Int): String =
        call("app.icon.use", mapOf("icon_id" to iconId.toString()), post = true).string("message")

    suspend fun sendCheckinReminderEmail(): String {
        val json = call("checkin.reminder", emptyMap(), post = true)
        return json.string("message")
    }

    suspend fun messageRemark(userId: Int): String =
        call("messages.remark.get", mapOf("target_id" to userId.toString())).string("remark")

    suspend fun setMessageRemark(userId: Int, remark: String): String {
        val json = call("messages.remark", mapOf("target_id" to userId.toString(), "remark" to remark), post = true)
        return json.string("remark")
    }

    suspend fun reportMessages(userId: Int, messageIds: List<Int>, reason: String): String {
        val json = call(
            "messages.report",
            mapOf("target_id" to userId.toString(), "message_ids" to messageIds.joinToString(","), "reason" to reason),
            post = true,
        )
        return json.string("message")
    }

    suspend fun sendMessage(userId: Int, content: String, type: String = "text", media: String = "", duration: Int = 0): MessageItem {
        val json = call(
            "messages.send",
            mapOf("user_id" to userId.toString(), "content" to content, "type" to type, "media" to media, "duration" to duration.toString()),
            post = true,
        )
        return parseMessage(json.getJSONObject("message"))
    }

    suspend fun user(id: Int): UserPage =
        parseUserPage(call("user", mapOf("id" to id.toString())))

    suspend fun search(query: String): SearchResult =
        parseSearch(call("search", mapOf("q" to query)))

    suspend fun boards(): List<Board> = parseBoards(call("boards").array("items"))

    suspend fun createBoard(name: String, slug: String, description: String, color: String): Board {
        val json = call(
            "board.create",
            mapOf(
                "name" to name,
                "slug" to slug,
                "description" to description,
                "color" to color,
            ),
            post = true,
        )
        return parseBoard(json.getJSONObject("board"))
    }

    suspend fun updateProfile(
        bio: String,
        showOfficialBadge: Boolean,
        notifyComment: Boolean = true,
        notifyMention: Boolean = true,
        notifyMessage: Boolean = true,
        notifySystem: Boolean = true,
        notifyEmail: Boolean = true,
        showFollowing: Boolean = true,
        showFollowers: Boolean = true,
        showFavorites: Boolean = true,
    ): User {
        val json = call(
            "profile.update",
            mapOf(
                "bio" to bio,
                "show_official_badge" to boolValue(showOfficialBadge),
                "notify_comment" to boolValue(notifyComment),
                "notify_mention" to boolValue(notifyMention),
                "notify_message" to boolValue(notifyMessage),
                "notify_system" to boolValue(notifySystem),
                "notify_email" to boolValue(notifyEmail),
                "show_following" to boolValue(showFollowing),
                "show_followers" to boolValue(showFollowers),
                "show_favorites" to boolValue(showFavorites),
            ),
            post = true,
        )
        return parseUser(json.optJSONObject("user"))
    }

    /** 申请修改用户名的邮箱验证码。 */
    suspend fun requestUsernameCode(): String {
        val json = call("profile.username.code", emptyMap(), post = true)
        return json.string("message", "验证码已发送到邮箱。")
    }

    /** 修改用户名，code 为邮箱验证码（后端关闭验证时可为空）。 */
    suspend fun changeUsername(username: String, code: String): String {
        val json = call(
            "profile.username",
            mapOf("username" to username, "code" to code),
            post = true,
        )
        return json.string("message", "用户名已更新。")
    }

    /** 申请修改密码的邮箱验证码。 */
    suspend fun requestPasswordCode(): String {
        val json = call("profile.password.code", emptyMap(), post = true)
        return json.string("message", "验证码已发送到邮箱。")
    }

    suspend fun uploadAvatar(uri: Uri): User {
        val json = uploadFile("profile.avatar", "avatar", uri)
        return parseUser(json.optJSONObject("user"))
    }

    suspend fun uploadPostImage(uri: Uri): String {
        val json = uploadFile("upload.image", "image", uri)
        return json.string("url")
    }

    suspend fun uploadVoice(uri: Uri): String {
        val json = uploadFile("upload.voice", "audio", uri)
        return json.string("url")
    }

    suspend fun changePassword(
        oldPassword: String,
        newPassword: String,
        confirm: String,
        code: String = "",
    ): String {
        val json = call(
            "profile.password",
            mapOf(
                "old_password" to oldPassword,
                "new_password" to newPassword,
                "new_password_confirm" to confirm,
                "confirm" to confirm,
                "code" to code,
            ),
            post = true,
        )
        return json.string("message", "密码已更新。")
    }

    suspend fun changeEmail(email: String, password: String): Pair<String, User> {
        val json = call(
            "profile.email",
            mapOf("email" to email, "password" to password),
            post = true,
        )
        return json.string("message") to parseUser(json.optJSONObject("user"))
    }

    suspend fun resendVerification(): String {
        val json = call("auth.email.resend", emptyMap(), post = true)
        return json.string("message")
    }

    suspend fun verifyApply(type: String, reason: String, proof: String): String {
        val json = call(
            "auth.verify.apply",
            mapOf("type" to type, "reason" to reason, "proof" to proof),
            post = true,
        )
        return json.string("message")
    }

    suspend fun verifyStatus(): VerifyStatus = parseVerifyStatus(call("auth.verify.status"))

    suspend fun updatePost(
        id: Int,
        title: String,
        boardId: Int,
        content: String,
        contentHtml: String = "",
        cover: String = "",
    ) {
        val params = mutableMapOf(
            "id" to id.toString(),
            "title" to title,
            "board_id" to boardId.toString(),
            "content" to content,
            "cover" to cover,
        )
        if (contentHtml.isNotBlank()) params["content_html"] = contentHtml
        call("post.update", params, post = true)
    }

    suspend fun deletePost(id: Int) {
        call("post.delete", mapOf("id" to id.toString()), post = true)
    }

    suspend fun featurePost(id: Int): Boolean =
        call("post.feature", mapOf("post_id" to id.toString()), post = true).optBoolean("featured")

    suspend fun pinComment(id: Int): Boolean =
        call("comment.pin", mapOf("comment_id" to id.toString()), post = true).optBoolean("pinned")

    suspend fun deleteComment(id: Int) {
        call("comment.delete", mapOf("comment_id" to id.toString()), post = true)
    }

    suspend fun onlineUsers(): List<User> {
        val array = call("online").array("items")
        return buildList {
            for (i in 0 until array.length()) {
                array.optJSONObject(i)?.let { add(parseUser(it)) }
            }
        }
    }

    suspend fun shop(): ShopData = parseMarketShop(call("market.shop"))

    suspend fun createMarketProduct(
        title: String,
        description: String,
        price: Int,
        stock: Int,
        image: String,
        requiresName: Boolean,
        requiresPhone: Boolean,
        requiresAddress: Boolean,
    ) {
        call(
            "market.create",
            mapOf(
                "title" to title,
                "description" to description,
                "price" to price.toString(),
                "stock" to stock.toString(),
                "image" to image,
                "requires_name" to boolValue(requiresName),
                "requires_phone" to boolValue(requiresPhone),
                "requires_address" to boolValue(requiresAddress),
            ),
            post = true,
        )
    }

    suspend fun marketOrder(
        productId: Int,
        quantity: Int,
        buyerName: String,
        buyerPhone: String,
        buyerAddress: String,
        note: String,
    ) {
        call(
            "market.order",
            mapOf(
                "product_id" to productId.toString(),
                "quantity" to quantity.toString(),
                "buyer_name" to buyerName,
                "buyer_phone" to buyerPhone,
                "buyer_address" to buyerAddress,
                "note" to note,
            ),
            post = true,
        )
    }

    suspend fun marketAction(orderId: Int, action: String) {
        call("market.action", mapOf("order_id" to orderId.toString(), "action" to action), post = true)
    }

    suspend fun inviteInfo(): InviteInfo = parseInvite(call("invite.info"))

    suspend fun regenerateInvite(): InviteInfo = parseInvite(call("invite.regenerate", post = true))

    suspend fun setDisplayCert(certId: Int) {
        call("cert.display", mapOf("cert_id" to certId.toString()), post = true)
    }

    suspend fun levels(): List<LevelInfo> = parseLevels(call("levels"))

    suspend fun ranking(type: String): List<RankingEntry> =
        parseRanking(call("ranking", mapOf("type" to type)))

    suspend fun membershipShop(): MembershipShopData =
        parseMembershipShop(call("membership.shop"))

    suspend fun buyMembership(priceId: Int): User {
        val json = call("membership.buy", mapOf("price_id" to priceId.toString()), post = true)
        return parseUser(json.optJSONObject("user"))
    }

    suspend fun about(): AboutData = parseAbout(call("about"))

    suspend fun legal(): LegalData {
        val json = call("legal")
        return LegalData(
            privacy = json.string("privacy"),
            terms = json.string("terms"),
            disclaimer = json.string("disclaimer"),
            updatedAt = json.string("updated_at"),
        )
    }

    suspend fun favorites(page: Int = 1): PostPage =
        parsePostPage(call("favorites", mapOf("page" to page.toString())))

    suspend fun myPosts(page: Int = 1): PostPage =
        parsePostPage(call("my.posts", mapOf("page" to page.toString())))

    suspend fun toggleFollow(userId: Int): Boolean =
        call("user.follow", mapOf("user_id" to userId.toString()), post = true)
            .optBoolean("following")

    /** 个人主页点赞：返回今日剩余额度与总点赞数。 */
    suspend fun likeProfile(userId: Int): ProfileLikeResult =
        parseProfileLike(call("profile.like", mapOf("user_id" to userId.toString()), post = true))

    /** 举报帖子 / 用户，ai_check=1 时返回 AI 初审结果。 */
    suspend fun reportCreate(
        type: String,
        targetId: Int,
        reason: String,
        contact: String,
    ): ReportOutcome {
        val json = call(
            "report.create",
            mapOf(
                "type" to type,
                "target_id" to targetId.toString(),
                "reason" to reason,
                "contact" to contact,
                "ai_check" to "1",
            ),
            post = true,
        )
        return parseReportOutcome(json)
    }

    /** 举报被 AI 驳回后申请人工审核。 */
    suspend fun reportAppeal(
        type: String,
        targetId: Int,
        reason: String,
        contact: String,
        reportId: Int = 0,
    ): String {
        val params = mutableMapOf(
            "type" to type,
            "target_id" to targetId.toString(),
            "reason" to reason,
            "contact" to contact,
            "ai_check" to "1",
        )
        if (reportId > 0) params["report_id"] = reportId.toString()
        val json = call("report.appeal", params, post = true)
        return json.string("message", "已提交人工审核申请。")
    }

    /** 被封禁 / 禁言后提交解封申诉。 */
    suspend fun appealCreate(reason: String, type: String = "ban"): String {
        val json = call(
            "appeal.create",
            mapOf("reason" to reason, "type" to type),
            post = true,
        )
        return json.string("message", "申诉已提交，请等待管理员处理。")
    }

    suspend fun follows(userId: Int, type: String): List<User> {
        val array = call(
            "user.follows",
            mapOf("id" to userId.toString(), "type" to type),
        ).array("items")
        return buildList {
            for (i in 0 until array.length()) {
                array.optJSONObject(i)?.let { add(parseUser(it)) }
            }
        }
    }

    private suspend fun uploadFile(action: String, field: String, uri: Uri): JSONObject =
        withContext(Dispatchers.IO) {
            val bytes = appContext.contentResolver.openInputStream(uri)?.use { it.readBytes() }
                ?: throw ApiException("无法读取图片。")
            if (bytes.size > 12 * 1024 * 1024) throw ApiException("图片不能超过 12MB。")
            val mime = appContext.contentResolver.getType(uri) ?: "image/jpeg"
            val extension = when {
                mime.contains("png") -> "png"
                mime.contains("webp") -> "webp"
                mime.contains("gif") -> "gif"
                else -> "jpg"
            }
            val body = MultipartBody.Builder()
                .setType(MultipartBody.FORM)
                .addFormDataPart(
                    field,
                    "upload.$extension",
                    bytes.toRequestBody(mime.toMediaType()),
                )
                .build()
            val url = BuildConfig.API_URL.toHttpUrl().newBuilder()
                .addQueryParameter("action", action)
                .build()
            val request = Request.Builder()
                .url(url)
                .header("Accept", "application/json")
                .header("User-Agent", "lxlovo-android/${BuildConfig.VERSION_NAME}")
                .header("X-App-Version-Code", BuildConfig.VERSION_CODE.toString())
                .apply {
                    prefs.authToken?.takeIf { it.isNotBlank() }?.let {
                        header("Authorization", "Bearer $it")
                    }
                }
                .post(body)
                .build()
            execute(request)
        }

    private fun boolValue(value: Boolean): String = if (value) "1" else "0"

    private suspend fun call(
        action: String,
        params: Map<String, String> = emptyMap(),
        post: Boolean = false,
    ): JSONObject = withContext(Dispatchers.IO) {
        val urlBuilder = (prefs.siteUrl.trimEnd('/') + "/api.php").toHttpUrl().newBuilder()
            .addQueryParameter("action", action)
        val body = if (post) {
            FormBody.Builder().apply {
                params.forEach { (key, value) -> add(key, value) }
            }.build()
        } else {
            params.forEach { (key, value) -> urlBuilder.addQueryParameter(key, value) }
            null
        }
        val requestBuilder = Request.Builder()
            .url(urlBuilder.build())
            .header("Accept", "application/json")
            .header("User-Agent", "lxlovo-android/${BuildConfig.VERSION_NAME}")
            .header("X-App-Version-Code", BuildConfig.VERSION_CODE.toString())
        prefs.authToken?.takeIf { it.isNotBlank() }?.let {
            requestBuilder.header("Authorization", "Bearer $it")
        }
        if (post) {
            requestBuilder.post(body!!)
        } else {
            requestBuilder.get()
        }
        execute(requestBuilder.build())
    }

    private fun execute(request: Request): JSONObject {
        client.newCall(request).execute().use { response ->
            val text = response.body?.string().orEmpty()
            val json = try {
                JSONObject(text)
            } catch (error: Exception) {
                throw ApiException(
                    if (response.code >= 500) "服务器暂时无法处理请求。" else "接口返回异常。",
                    response.code,
                )
            }
            if (!response.isSuccessful || !json.optBoolean("ok", false)) {
                if (response.code == 401) {
                    prefs.clearAuth()
                }
                throw ApiException(
                    json.optString("message", "请求失败（${response.code}）"),
                    response.code,
                )
            }
            return json
        }
    }
}
