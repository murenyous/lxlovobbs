package com.bbs.lxlovo.top.util

import android.content.ComponentName
import android.content.Context
import android.content.pm.PackageManager

object AppIconManager {
    fun apply(context: Context, style: String): Boolean {
        val packageName = context.packageName
        val default = ComponentName(packageName, "$packageName.MainActivityDefault")
        val alt = ComponentName(packageName, "$packageName.MainActivityAlt")
        val useAlt = style == "alt"
        return runCatching {
            val pm = context.packageManager
            pm.setComponentEnabledSetting(
                default,
                if (useAlt) PackageManager.COMPONENT_ENABLED_STATE_DISABLED
                else PackageManager.COMPONENT_ENABLED_STATE_ENABLED,
                PackageManager.DONT_KILL_APP,
            )
            pm.setComponentEnabledSetting(
                alt,
                if (useAlt) PackageManager.COMPONENT_ENABLED_STATE_ENABLED
                else PackageManager.COMPONENT_ENABLED_STATE_DISABLED,
                PackageManager.DONT_KILL_APP,
            )
            true
        }.getOrDefault(false)
    }
}
