package com.bbs.lxlovo.top.work

import android.content.Context
import androidx.work.ExistingWorkPolicy
import androidx.work.OneTimeWorkRequestBuilder
import androidx.work.WorkManager
import com.bbs.lxlovo.top.data.AppPrefs
import java.util.Calendar
import java.util.concurrent.TimeUnit

object CheckinReminderScheduler {
    private const val WORK_NAME = "lxlovo_checkin_reminder"

    fun schedule(context: Context) {
        val prefs = AppPrefs(context)
        val manager = WorkManager.getInstance(context)
        manager.cancelUniqueWork(WORK_NAME)
        if (!prefs.checkinReminderEnabled || !prefs.isLoggedIn) return
        val now = Calendar.getInstance()
        val target = Calendar.getInstance().apply {
            set(Calendar.HOUR_OF_DAY, prefs.checkinReminderMinutes / 60)
            set(Calendar.MINUTE, prefs.checkinReminderMinutes % 60)
            set(Calendar.SECOND, 0)
            set(Calendar.MILLISECOND, 0)
            if (timeInMillis <= now.timeInMillis) add(Calendar.DAY_OF_MONTH, 1)
        }
        val delay = target.timeInMillis - now.timeInMillis
        val request = OneTimeWorkRequestBuilder<CheckinReminderWorker>()
            .setInitialDelay(delay, TimeUnit.MILLISECONDS)
            .build()
        manager.enqueueUniqueWork(WORK_NAME, ExistingWorkPolicy.REPLACE, request)
    }

    fun cancel(context: Context) {
        WorkManager.getInstance(context).cancelUniqueWork(WORK_NAME)
    }
}
