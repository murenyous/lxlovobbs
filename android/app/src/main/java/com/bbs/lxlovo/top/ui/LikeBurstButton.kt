package com.bbs.lxlovo.top.ui

import androidx.compose.animation.core.Animatable
import androidx.compose.animation.core.Spring
import androidx.compose.animation.core.animateIntAsState
import androidx.compose.animation.core.keyframes
import androidx.compose.animation.core.spring
import androidx.compose.animation.core.tween
import androidx.compose.animation.animateColorAsState
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Favorite
import androidx.compose.material.icons.outlined.FavoriteBorder
import androidx.compose.material3.FilledTonalButton
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.unit.dp
import kotlin.math.cos
import kotlin.math.sin

@Composable
fun LikeBurstButton(
    liked: Boolean,
    count: Int,
    onToggle: () -> Unit,
) {
    var burstKey by remember { mutableIntStateOf(0) }
    val progress = remember { Animatable(0f) }
    val scale = remember { Animatable(1f) }
    val tint by animateColorAsState(
        targetValue = if (liked) MaterialTheme.colorScheme.error else MaterialTheme.colorScheme.onSecondaryContainer,
        animationSpec = tween(600),
        label = "likeTint",
    )
    val shownCount by animateIntAsState(targetValue = count, animationSpec = tween(600), label = "likeCount")

    LaunchedEffect(burstKey) {
        if (burstKey == 0) return@LaunchedEffect
        progress.snapTo(0f)
        scale.snapTo(1f)
        scale.animateTo(1f, animationSpec = keyframes {
            durationMillis = 600
            1f at 0
            0.8f at 90
            1.2f at 230
            1f at 430
        })
        progress.animateTo(1f, animationSpec = tween(600))
    }

    FilledTonalButton(
        onClick = {
            if (!liked) burstKey++
            onToggle()
        },
        shape = RoundedCornerShape(50),
    ) {
        Box(contentAlignment = Alignment.Center) {
            if (progress.value > 0f && progress.value < 1f) {
                Canvas(Modifier.size(56.dp)) {
                    val colors = listOf(Color(0xFFFF5A5F), Color(0xFFFFC857), Color(0xFF4F5BD5), Color(0xFF37C978))
                    repeat(8) { i ->
                        val angle = Math.toRadians((i * 45.0 - 90.0))
                        val distance = size.minDimension * (0.16f + 0.30f * progress.value)
                        val p = Offset(
                            center.x + cos(angle).toFloat() * distance,
                            center.y + sin(angle).toFloat() * distance,
                        )
                        drawCircle(colors[i % colors.size].copy(alpha = (1f - progress.value).coerceIn(0f, 1f)), radius = 3.dp.toPx(), center = p)
                    }
                }
            }
            Icon(
                if (liked) Icons.Outlined.Favorite else Icons.Outlined.FavoriteBorder,
                contentDescription = if (liked) "取消点赞" else "点赞",
                modifier = Modifier.size(18.dp).graphicsLayer { scaleX = scale.value; scaleY = scale.value },
                tint = tint,
            )
        }
        Spacer(Modifier.width(5.dp))
        Text(if (liked) "已赞 $shownCount" else "点赞 $shownCount")
    }
}
