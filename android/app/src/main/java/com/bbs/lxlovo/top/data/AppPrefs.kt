package com.bbs.lxlovo.top.data

import android.content.Context
import android.content.SharedPreferences
import com.bbs.lxlovo.top.BuildConfig

class AppPrefs(context: Context) {
    private val prefs: SharedPreferences =
        context.applicationContext.getSharedPreferences("lxlovo_app", Context.MODE_PRIVATE)

    var useInAppBrowser: Boolean
        get() = prefs.getBoolean(KEY_IN_APP_BROWSER, true)
        set(value) = prefs.edit().putBoolean(KEY_IN_APP_BROWSER, value).apply()

    var skippedVersionCode: Int
        get() = prefs.getInt(KEY_SKIPPED_VERSION, 0)
        set(value) = prefs.edit().putInt(KEY_SKIPPED_VERSION, value).apply()

    var backgroundNotifications: Boolean
        get() = prefs.getBoolean(KEY_BACKGROUND_NOTIFICATIONS, true)
        set(value) = prefs.edit().putBoolean(KEY_BACKGROUND_NOTIFICATIONS, value).apply()

    var lastNoticeId: Int
        get() = prefs.getInt(KEY_LAST_NOTICE_ID, 0)
        set(value) = prefs.edit().putInt(KEY_LAST_NOTICE_ID, value).apply()

    /** 复制/分享帖子链接时是否带上标题。 */
    var copyShareTitle: Boolean
        get() = prefs.getBoolean(KEY_COPY_SHARE_TITLE, true)
        set(value) = prefs.edit().putBoolean(KEY_COPY_SHARE_TITLE, value).apply()

    var appIconStyle: String
        get() = prefs.getString(KEY_APP_ICON, "default") ?: "default"
        set(value) = prefs.edit().putString(KEY_APP_ICON, value).apply()

    var splashEnabled: Boolean
        get() = prefs.getBoolean(KEY_SPLASH_ENABLED, true)
        set(value) = prefs.edit().putBoolean(KEY_SPLASH_ENABLED, value).apply()

    var siteUrl: String
        get() = prefs.getString(KEY_SITE_URL, BuildConfig.SITE_URL.trimEnd('/'))?.trimEnd('/') ?: BuildConfig.SITE_URL.trimEnd('/')
        set(value) = prefs.edit().putString(KEY_SITE_URL, value.trimEnd('/')).apply()

    var onboarded: Boolean
        get() = prefs.getBoolean(KEY_ONBOARDED, false)
        set(value) = prefs.edit().putBoolean(KEY_ONBOARDED, value).apply()

    var checkinReminderEnabled: Boolean
        get() = prefs.getBoolean(KEY_CHECKIN_REMINDER, false)
        set(value) = prefs.edit().putBoolean(KEY_CHECKIN_REMINDER, value).apply()

    var checkinReminderMinutes: Int
        get() = prefs.getInt(KEY_CHECKIN_REMINDER_MINUTES, 8 * 60)
        set(value) = prefs.edit().putInt(KEY_CHECKIN_REMINDER_MINUTES, value).apply()

    var checkinReminderApp: Boolean
        get() = prefs.getBoolean(KEY_CHECKIN_REMINDER_APP, true)
        set(value) = prefs.edit().putBoolean(KEY_CHECKIN_REMINDER_APP, value).apply()

    var checkinReminderEmail: Boolean
        get() = prefs.getBoolean(KEY_CHECKIN_REMINDER_EMAIL, false)
        set(value) = prefs.edit().putBoolean(KEY_CHECKIN_REMINDER_EMAIL, value).apply()

    /** 私信会话页：是否显示对方头像。 */
    var chatShowOtherAvatar: Boolean
        get() = prefs.getBoolean(KEY_CHAT_OTHER_AVATAR, true)
        set(value) = prefs.edit().putBoolean(KEY_CHAT_OTHER_AVATAR, value).apply()

    /** 私信会话页：是否显示自己头像。 */
    var chatShowSelfAvatar: Boolean
        get() = prefs.getBoolean(KEY_CHAT_SELF_AVATAR, true)
        set(value) = prefs.edit().putBoolean(KEY_CHAT_SELF_AVATAR, value).apply()

    /** 私信会话页：是否显示消息时间。 */
    var chatShowTime: Boolean
        get() = prefs.getBoolean(KEY_CHAT_SHOW_TIME, true)
        set(value) = prefs.edit().putBoolean(KEY_CHAT_SHOW_TIME, value).apply()

    val recentSearches: List<String>
        get() = prefs.getString(KEY_RECENT_SEARCHES, "")
            ?.split('\n')
            ?.map { it.trim() }
            ?.filter { it.isNotEmpty() }
            ?.take(8)
            ?: emptyList()

    fun addRecentSearch(query: String) {
        val text = query.trim().replace('\n', ' ')
        if (text.isEmpty()) return
        val updated = (listOf(text) + recentSearches.filter { !it.equals(text, ignoreCase = true) })
            .take(8)
            .joinToString("\n")
        prefs.edit().putString(KEY_RECENT_SEARCHES, updated).apply()
    }

    fun clearRecentSearches() {
        prefs.edit().remove(KEY_RECENT_SEARCHES).apply()
    }

    var authToken: String?
        get() = prefs.getString(KEY_AUTH_TOKEN, null)
        set(value) = prefs.edit().putString(KEY_AUTH_TOKEN, value).apply()

    val isLoggedIn: Boolean
        get() = !authToken.isNullOrBlank()

    val hasBrowserPreference: Boolean
        get() = prefs.contains(KEY_IN_APP_BROWSER)

    fun applyBrowserDefault(value: Boolean) {
        if (!hasBrowserPreference) {
            prefs.edit().putBoolean(KEY_IN_APP_BROWSER, value).apply()
        }
    }

    fun clearAuth() {
        prefs.edit().remove(KEY_AUTH_TOKEN).apply()
    }

    fun clearSkippedVersion() {
        prefs.edit().remove(KEY_SKIPPED_VERSION).apply()
    }

    companion object {
        private const val KEY_IN_APP_BROWSER = "use_in_app_browser"
        private const val KEY_SKIPPED_VERSION = "skipped_version_code"
        private const val KEY_AUTH_TOKEN = "auth_token"
        private const val KEY_BACKGROUND_NOTIFICATIONS = "background_notifications"
        private const val KEY_LAST_NOTICE_ID = "last_notice_id"
        private const val KEY_RECENT_SEARCHES = "recent_searches"
        private const val KEY_COPY_SHARE_TITLE = "copy_share_title"
        private const val KEY_APP_ICON = "app_icon_style"
        private const val KEY_SPLASH_ENABLED = "splash_enabled"
        private const val KEY_SITE_URL = "site_url"
        private const val KEY_ONBOARDED = "onboarded"
        private const val KEY_CHECKIN_REMINDER = "checkin_reminder"
        private const val KEY_CHECKIN_REMINDER_MINUTES = "checkin_reminder_minutes"
        private const val KEY_CHECKIN_REMINDER_APP = "checkin_reminder_app"
        private const val KEY_CHECKIN_REMINDER_EMAIL = "checkin_reminder_email"
        private const val KEY_CHAT_OTHER_AVATAR = "chat_show_other_avatar"
        private const val KEY_CHAT_SELF_AVATAR = "chat_show_self_avatar"
        private const val KEY_CHAT_SHOW_TIME = "chat_show_time"
    }
}
