package com.bbs.lxlovo.top.work

import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import androidx.core.app.NotificationCompat
import androidx.work.CoroutineWorker
import androidx.work.WorkerParameters
import com.bbs.lxlovo.top.MainActivity
import com.bbs.lxlovo.top.R
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.AppPrefs
import java.util.Calendar

class CheckinReminderWorker(context: Context, params: WorkerParameters) : CoroutineWorker(context, params) {
    override suspend fun doWork(): Result {
        val prefs = AppPrefs(applicationContext)
        if (!prefs.checkinReminderEnabled || !prefs.isLoggedIn) return Result.success()
        if (prefs.checkinReminderApp) {
            showNotification()
        }
        if (prefs.checkinReminderEmail) {
            runCatching { ApiClient(applicationContext).sendCheckinReminderEmail() }
        }
        CheckinReminderScheduler.schedule(applicationContext)
        return Result.success()
    }

    private fun showNotification() {
        val manager = applicationContext.getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
        if (android.os.Build.VERSION.SDK_INT >= android.os.Build.VERSION_CODES.O) {
            manager.createNotificationChannel(
                NotificationChannel(CHANNEL_ID, "签到提醒", NotificationManager.IMPORTANCE_DEFAULT)
            )
        }
        val intent = Intent(applicationContext, MainActivity::class.java)
        val pending = PendingIntent.getActivity(
            applicationContext, 0, intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
        )
        val notification = NotificationCompat.Builder(applicationContext, CHANNEL_ID)
            .setSmallIcon(R.mipmap.ic_launcher)
            .setContentTitle("该签到啦")
            .setContentText("打开 lxlovo 完成今天的签到，继续积累经验和金币。")
            .setContentIntent(pending)
            .setAutoCancel(true)
            .build()
        manager.notify(8801, notification)
    }

    companion object {
        private const val CHANNEL_ID = "lxlovo_checkin_reminder"
    }
}
