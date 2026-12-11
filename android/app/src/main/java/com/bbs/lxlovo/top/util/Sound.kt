package com.bbs.lxlovo.top.util

import android.content.Context
import android.media.AudioManager
import android.media.ToneGenerator

fun playClick(context: Context) {
    runCatching {
        val tone = ToneGenerator(AudioManager.STREAM_MUSIC, 55)
        tone.startTone(ToneGenerator.TONE_PROP_BEEP, 35)
        android.os.Handler(android.os.Looper.getMainLooper()).postDelayed({ tone.release() }, 120)
    }
}
