package com.bbs.lxlovo.top.notify

import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.app.Service
import android.content.Context
import android.content.Intent
import android.content.pm.ServiceInfo
import android.media.AudioAttributes
import android.os.Build
import android.os.IBinder
import androidx.core.app.NotificationCompat
import androidx.core.content.ContextCompat
import com.bbs.lxlovo.top.MainActivity
import com.bbs.lxlovo.top.R
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.ApiException
import com.bbs.lxlovo.top.data.AppPrefs
import com.bbs.lxlovo.top.data.NotificationItem
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.Job
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.cancel
import kotlinx.coroutines.delay
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch

class MessageService : Service() {
    private val scope = CoroutineScope(SupervisorJob() + Dispatchers.IO)
    private lateinit var prefs: AppPrefs
    private lateinit var api: ApiClient
    private var pollJob: Job? = null

    override fun onCreate() {
        super.onCreate()
        prefs = AppPrefs(this)
        api = ApiClient(this)
    }

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        createChannels()
        if (!prefs.isLoggedIn || !prefs.backgroundNotifications) {
            stopSelf()
            return START_NOT_STICKY
        }
        try {
            val notification = serviceNotification()
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
                startForeground(
                    SERVICE_NOTIFICATION_ID,
                    notification,
                    ServiceInfo.FOREGROUND_SERVICE_TYPE_DATA_SYNC,
                )
            } else {
                startForeground(SERVICE_NOTIFICATION_ID, notification)
            }
        } catch (error: Exception) {
            stopSelf()
            return START_NOT_STICKY
        }
        if (pollJob == null) {
            pollJob = scope.launch { pollLoop() }
        }
        return START_STICKY
    }

    private suspend fun pollLoop() {
        while (scope.isActive) {
            if (!prefs.isLoggedIn || !prefs.backgroundNotifications) {
                stopSelf()
                return
            }
            try {
                val page = api.notifications(1)
                val items = page.items.sortedBy { it.id }
                val lastSeen = prefs.lastNoticeId
                if (lastSeen <= 0) {
                    prefs.lastNoticeId = items.maxOfOrNull { it.id } ?: 0
                } else {
                    val fresh = items.filter { it.id > lastSeen && !it.isRead }
                    if (fresh.isNotEmpty()) {
                        showNotification(fresh)
                        prefs.lastNoticeId = maxOf(lastSeen, fresh.maxOf { it.id })
                    } else {
                        items.maxOfOrNull { it.id }?.let {
                            if (it > lastSeen) prefs.lastNoticeId = it
                        }
                    }
                }
            } catch (error: ApiException) {
                if (error.statusCode == 401) {
                    stopSelf()
                    return
                }
            } catch (_: Exception) {
            }
            delay(45_000)
        }
    }

    private fun showNotification(items: List<NotificationItem>) {
        val latest = items.maxByOrNull { it.id } ?: return
        val contentIntent = PendingIntent.getActivity(
            this,
            0,
            Intent(this, MainActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP
                putExtra("open_notifications", true)
            },
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
        )
        val text = if (items.size > 1) {
            "你有 ${items.size} 条新消息 · ${latest.title.ifBlank { latest.message }}"
        } else {
            latest.title.ifBlank { latest.message }
        }
        val notification = NotificationCompat.Builder(this, CHANNEL_MESSAGES)
            .setSmallIcon(R.drawable.ic_stat_lxlovo)
            .setContentTitle("lxlovo")
            .setContentText(text)
            .setStyle(NotificationCompat.BigTextStyle().bigText(text))
            .setContentIntent(contentIntent)
            .setAutoCancel(true)
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setCategory(NotificationCompat.CATEGORY_MESSAGE)
            .setDefaults(NotificationCompat.DEFAULT_SOUND or NotificationCompat.DEFAULT_VIBRATE)
            .build()
        runCatching {
            androidx.core.app.NotificationManagerCompat.from(this)
                .notify(MESSAGE_NOTIFICATION_ID, notification)
        }
    }

    private fun serviceNotification(): Notification {
        val contentIntent = PendingIntent.getActivity(
            this,
            0,
            Intent(this, MainActivity::class.java),
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
        )
        return NotificationCompat.Builder(this, CHANNEL_SERVICE)
            .setSmallIcon(R.drawable.ic_stat_lxlovo)
            .setContentTitle("lxlovo 后台消息提醒")
            .setContentText("正在关注私信与回复")
            .setContentIntent(contentIntent)
            .setOngoing(true)
            .setPriority(NotificationCompat.PRIORITY_LOW)
            .setCategory(NotificationCompat.CATEGORY_SERVICE)
            .build()
    }

    private fun createChannels() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val manager = getSystemService(NotificationManager::class.java)
        val serviceChannel = NotificationChannel(
            CHANNEL_SERVICE,
            "后台消息服务",
            NotificationManager.IMPORTANCE_LOW,
        ).apply {
            description = "保持 lxlovo 在后台接收私信与回复提醒"
            setShowBadge(false)
        }
        val messageChannel = NotificationChannel(
            CHANNEL_MESSAGES,
            "私信与回复",
            NotificationManager.IMPORTANCE_HIGH,
        ).apply {
            description = "收到新私信、回复或提及时提醒"
            enableVibration(true)
            setSound(
                android.provider.Settings.System.DEFAULT_NOTIFICATION_URI,
                AudioAttributes.Builder()
                    .setUsage(AudioAttributes.USAGE_NOTIFICATION)
                    .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
                    .build(),
            )
        }
        manager.createNotificationChannels(listOf(serviceChannel, messageChannel))
    }

    override fun onDestroy() {
        pollJob?.cancel()
        scope.cancel()
        super.onDestroy()
    }

    override fun onBind(intent: Intent?): IBinder? = null

    companion object {
        private const val CHANNEL_SERVICE = "lxlovo_background_service"
        private const val CHANNEL_MESSAGES = "lxlovo_messages"
        private const val SERVICE_NOTIFICATION_ID = 4101
        private const val MESSAGE_NOTIFICATION_ID = 4102

        fun start(context: Context) {
            val prefs = AppPrefs(context)
            if (!prefs.isLoggedIn || !prefs.backgroundNotifications) return
            runCatching {
                ContextCompat.startForegroundService(
                    context,
                    Intent(context, MessageService::class.java),
                )
            }
        }

        fun stop(context: Context) {
            context.stopService(Intent(context, MessageService::class.java))
        }

        fun restartIfEnabled(context: Context) {
            stop(context)
            start(context)
        }
    }
}
