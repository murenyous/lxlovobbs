package com.bbs.lxlovo.top.ui.screens

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.ArrowBack
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.LevelInfo
import com.bbs.lxlovo.top.ui.ErrorBox
import com.bbs.lxlovo.top.ui.parseColor

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun LevelsScreen(
    api: ApiClient,
    currentLevel: Int,
    currentExp: Int = 0,
    onBack: () -> Unit,
    modifier: Modifier = Modifier,
) {
    var levels by remember { mutableStateOf<List<LevelInfo>>(emptyList()) }
    var error by remember { mutableStateOf<String?>(null) }
    var key by remember { mutableStateOf(0) }

    LaunchedEffect(key) {
        try {
            levels = api.levels()
        } catch (e: Exception) {
            error = e.message ?: "等级加载失败。"
        }
    }

    BackHandler(onBack = onBack)

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("用户等级") },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "返回")
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(containerColor = MaterialTheme.colorScheme.surface.copy(alpha = 0.96f)),
            )
        },
        modifier = modifier,
    ) { padding ->
        if (error != null) {
            ErrorBox(error!!) { key++ }
        } else {
            LazyColumn(
                modifier = Modifier.fillMaxSize().padding(padding),
                contentPadding = PaddingValues(16.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp),
            ) {
                item {
                    val current = levels.firstOrNull { it.level == currentLevel }
                    val min = current?.minExp ?: 0
                    val max = current?.maxExp ?: (min + 1)
                    val progress = if (max > min) ((currentExp - min).toFloat() / (max - min)).coerceIn(0f, 1f) else 0f
                    Surface(
                        modifier = Modifier.fillMaxWidth(),
                        shape = androidx.compose.foundation.shape.RoundedCornerShape(22.dp),
                        color = MaterialTheme.colorScheme.primaryContainer,
                    ) {
                        Column(Modifier.padding(16.dp)) {
                            Text("当前等级 Lv.$currentLevel", fontWeight = FontWeight.Bold)
                            Spacer(Modifier.height(8.dp))
                            LinearProgressIndicator(progress = { progress }, modifier = Modifier.fillMaxWidth())
                            Spacer(Modifier.height(6.dp))
                            Text("$currentExp EXP" + (current?.maxExp?.let { " / $it EXP" } ?: ""), style = MaterialTheme.typography.labelSmall)
                        }
                    }
                }
                items(levels, key = { it.level }) { level ->
                    val color = parseColor(level.color)
                    Surface(
                        modifier = Modifier.fillMaxWidth(),
                        shape = androidx.compose.foundation.shape.RoundedCornerShape(16.dp),
                        color = if (level.level == currentLevel) color.copy(alpha = 0.12f) else MaterialTheme.colorScheme.surfaceContainerLow,
                    ) {
                        Row(Modifier.padding(14.dp)) {
                            Text("Lv.${level.level}", color = color, fontWeight = FontWeight.Black, modifier = Modifier.width(52.dp))
                            Column(Modifier.weight(1f)) {
                                Text(level.name, fontWeight = FontWeight.Bold, color = color)
                                Text(
                                    "${level.minExp} EXP" + (level.maxExp?.let { " - $it EXP" } ?: " 以上"),
                                    style = MaterialTheme.typography.labelSmall,
                                    color = MaterialTheme.colorScheme.outline,
                                )
                            }
                            if (level.level == currentLevel) {
                                Text("当前", color = color, style = MaterialTheme.typography.labelSmall)
                            }
                        }
                    }
                }
            }
        }
    }
}
