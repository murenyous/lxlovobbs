package com.bbs.lxlovo.top.ui.screens

import android.net.Uri
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.ArrowBack
import androidx.compose.material.icons.outlined.CameraAlt
import androidx.compose.material.icons.outlined.Lock
import androidx.compose.material.icons.outlined.Person
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.User
import com.bbs.lxlovo.top.ui.EmailVerifiedChip
import com.bbs.lxlovo.top.ui.LxlovoAvatar
import com.bbs.lxlovo.top.ui.UserBadges
import com.bbs.lxlovo.top.ui.formatChineseDate
import kotlinx.coroutines.launch

/**
 * 个人资料编辑页：头像、用户名、密码与简介。
 * 后端接口：profile.username.code / profile.username / profile.password.code / profile.password。
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ProfileEditScreen(
    api: ApiClient,
    user: User,
    onBack: () -> Unit,
    onUserUpdated: (User) -> Unit,
) {
    val scope = rememberCoroutineScope()
    var profile by remember { mutableStateOf(user) }
    var avatarUploading by remember { mutableStateOf(false) }
    var avatarMessage by remember { mutableStateOf<String?>(null) }

    var username by remember { mutableStateOf(user.username) }
    var usernameCode by remember { mutableStateOf("") }
    var usernameCodeBusy by remember { mutableStateOf(false) }
    var usernameBusy by remember { mutableStateOf(false) }
    var usernameMessage by remember { mutableStateOf<String?>(null) }
    var usernameError by remember { mutableStateOf<String?>(null) }

    var oldPassword by remember { mutableStateOf("") }
    var newPassword by remember { mutableStateOf("") }
    var confirmPassword by remember { mutableStateOf("") }
    var passwordCode by remember { mutableStateOf("") }
    var passwordCodeBusy by remember { mutableStateOf(false) }
    var passwordBusy by remember { mutableStateOf(false) }
    var passwordMessage by remember { mutableStateOf<String?>(null) }
    var passwordError by remember { mutableStateOf<String?>(null) }

    var bio by remember { mutableStateOf(user.bio) }
    var bioBusy by remember { mutableStateOf(false) }
    var bioMessage by remember { mutableStateOf<String?>(null) }
    var bioError by remember { mutableStateOf<String?>(null) }

    LaunchedEffect(user) {
        profile = user
        username = user.username
        bio = user.bio
    }

    fun applyUser(updated: User) {
        profile = updated
        onUserUpdated(updated)
    }

    suspend fun refreshMe() {
        runCatching { api.me().user }.getOrNull()?.let { applyUser(it) }
    }

    val avatarPicker = rememberLauncherForActivityResult(
        ActivityResultContracts.GetContent()
    ) { uri: Uri? ->
        if (uri == null || avatarUploading) return@rememberLauncherForActivityResult
        avatarUploading = true
        avatarMessage = null
        scope.launch {
            try {
                val updated = api.uploadAvatar(uri)
                applyUser(updated)
                avatarMessage = "头像已更新"
            } catch (exception: Exception) {
                avatarMessage = exception.message ?: "头像上传失败。"
            } finally {
                avatarUploading = false
            }
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("编辑资料") },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.Outlined.ArrowBack, contentDescription = "返回")
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = MaterialTheme.colorScheme.surface.copy(alpha = 0.96f),
                ),
            )
        },
    ) { padding ->
        LazyColumn(
            modifier = Modifier.fillMaxSize().padding(padding),
            contentPadding = PaddingValues(start = 16.dp, end = 16.dp, top = 12.dp, bottom = 28.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            item {
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(26.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.primaryContainer),
                ) {
                    Column(
                        modifier = Modifier.fillMaxWidth().padding(22.dp),
                        horizontalAlignment = Alignment.CenterHorizontally,
                    ) {
                        Column(
                            modifier = Modifier.clickable(enabled = !avatarUploading) {
                                avatarPicker.launch("image/*")
                            },
                            horizontalAlignment = Alignment.CenterHorizontally,
                        ) {
                            LxlovoAvatar(profile, 104)
                            Spacer(Modifier.height(8.dp))
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                if (avatarUploading) {
                                    CircularProgressIndicator(Modifier.size(14.dp), strokeWidth = 2.dp)
                                    Spacer(Modifier.width(5.dp))
                                } else {
                                    Icon(
                                        Icons.Outlined.CameraAlt,
                                        contentDescription = null,
                                        modifier = Modifier.size(15.dp),
                                    )
                                    Spacer(Modifier.width(5.dp))
                                }
                                Text(
                                    if (avatarUploading) "上传中…" else "点击更换头像",
                                    style = MaterialTheme.typography.labelMedium,
                                )
                            }
                        }
                        Spacer(Modifier.height(10.dp))
                        Text(
                            profile.username,
                            style = MaterialTheme.typography.titleLarge,
                            fontWeight = FontWeight.ExtraBold,
                        )
                        Text(
                            "ID ${profile.id} · 加入于 ${formatChineseDate(profile.createdAt)}",
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.onPrimaryContainer.copy(alpha = 0.68f),
                        )
                        Spacer(Modifier.height(6.dp))
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            UserBadges(profile, 3)
                            if (profile.emailVerified) {
                                Spacer(Modifier.width(6.dp))
                                EmailVerifiedChip()
                            }
                        }
                        avatarMessage?.let {
                            Spacer(Modifier.height(6.dp))
                            Text(it, style = MaterialTheme.typography.labelSmall)
                        }
                    }
                }
            }

            item {
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(24.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceContainerLow),
                ) {
                    Column(modifier = Modifier.padding(18.dp)) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Icon(
                                Icons.Outlined.Person,
                                contentDescription = null,
                                modifier = Modifier.size(18.dp),
                                tint = MaterialTheme.colorScheme.primary,
                            )
                            Spacer(Modifier.width(8.dp))
                            Text(
                                "用户名",
                                style = MaterialTheme.typography.titleSmall,
                                fontWeight = FontWeight.Bold,
                            )
                        }
                        Spacer(Modifier.height(10.dp))
                        OutlinedTextField(
                            value = username,
                            onValueChange = { username = it.take(24) },
                            label = { Text("新用户名") },
                            singleLine = true,
                            shape = RoundedCornerShape(16.dp),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        Spacer(Modifier.height(8.dp))
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            OutlinedTextField(
                                value = usernameCode,
                                onValueChange = { value ->
                                    usernameCode = value.filter { it.isDigit() }.take(4)
                                },
                                label = { Text("邮箱验证码") },
                                placeholder = { Text("4 位数字") },
                                singleLine = true,
                                shape = RoundedCornerShape(16.dp),
                                modifier = Modifier.weight(1f),
                            )
                            Spacer(Modifier.width(8.dp))
                            TextButton(
                                onClick = {
                                    if (usernameCodeBusy) return@TextButton
                                    usernameCodeBusy = true
                                    usernameMessage = null
                                    usernameError = null
                                    scope.launch {
                                        try {
                                            usernameMessage = api.requestUsernameCode()
                                        } catch (exception: Exception) {
                                            usernameError = exception.message ?: "验证码发送失败。"
                                        } finally {
                                            usernameCodeBusy = false
                                        }
                                    }
                                },
                                enabled = !usernameCodeBusy,
                            ) {
                                if (usernameCodeBusy) {
                                    CircularProgressIndicator(Modifier.size(16.dp), strokeWidth = 2.dp)
                                } else {
                                    Text("获取验证码")
                                }
                            }
                        }
                        Spacer(Modifier.height(4.dp))
                        Text(
                            "修改用户名需要邮箱验证码；若站点关闭了验证，可留空直接提交。",
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.outline,
                        )
                        usernameMessage?.let {
                            Spacer(Modifier.height(6.dp))
                            Text(it, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.primary)
                        }
                        usernameError?.let {
                            Spacer(Modifier.height(6.dp))
                            Text(it, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.error)
                        }
                        Spacer(Modifier.height(10.dp))
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.End) {
                            Button(
                                onClick = {
                                    if (usernameBusy) return@Button
                                    val target = username.trim()
                                    if (target.length < 2) {
                                        usernameError = "用户名至少需要 2 个字符。"
                                        return@Button
                                    }
                                    usernameBusy = true
                                    usernameMessage = null
                                    usernameError = null
                                    scope.launch {
                                        try {
                                            usernameMessage = api.changeUsername(target, usernameCode)
                                            refreshMe()
                                        } catch (exception: Exception) {
                                            usernameError = exception.message ?: "用户名修改失败。"
                                        } finally {
                                            usernameBusy = false
                                        }
                                    }
                                },
                                enabled = !usernameBusy,
                            ) {
                                if (usernameBusy) {
                                    CircularProgressIndicator(
                                        Modifier.size(16.dp),
                                        strokeWidth = 2.dp,
                                        color = MaterialTheme.colorScheme.onPrimary,
                                    )
                                } else {
                                    Text("保存用户名")
                                }
                            }
                        }
                    }
                }
            }

            item {
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(24.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceContainerLow),
                ) {
                    Column(modifier = Modifier.padding(18.dp)) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Icon(
                                Icons.Outlined.Lock,
                                contentDescription = null,
                                modifier = Modifier.size(18.dp),
                                tint = MaterialTheme.colorScheme.primary,
                            )
                            Spacer(Modifier.width(8.dp))
                            Text(
                                "修改密码",
                                style = MaterialTheme.typography.titleSmall,
                                fontWeight = FontWeight.Bold,
                            )
                        }
                        Spacer(Modifier.height(10.dp))
                        OutlinedTextField(
                            value = oldPassword,
                            onValueChange = { oldPassword = it },
                            label = { Text("当前密码") },
                            singleLine = true,
                            visualTransformation = PasswordVisualTransformation(),
                            shape = RoundedCornerShape(16.dp),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        Spacer(Modifier.height(8.dp))
                        OutlinedTextField(
                            value = newPassword,
                            onValueChange = { newPassword = it },
                            label = { Text("新密码（至少 8 位）") },
                            singleLine = true,
                            visualTransformation = PasswordVisualTransformation(),
                            shape = RoundedCornerShape(16.dp),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        Spacer(Modifier.height(8.dp))
                        OutlinedTextField(
                            value = confirmPassword,
                            onValueChange = { confirmPassword = it },
                            label = { Text("确认新密码") },
                            singleLine = true,
                            visualTransformation = PasswordVisualTransformation(),
                            shape = RoundedCornerShape(16.dp),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        Spacer(Modifier.height(8.dp))
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            OutlinedTextField(
                                value = passwordCode,
                                onValueChange = { value ->
                                    passwordCode = value.filter { it.isDigit() }.take(4)
                                },
                                label = { Text("邮箱验证码") },
                                placeholder = { Text("4 位数字") },
                                singleLine = true,
                                shape = RoundedCornerShape(16.dp),
                                modifier = Modifier.weight(1f),
                            )
                            Spacer(Modifier.width(8.dp))
                            TextButton(
                                onClick = {
                                    if (passwordCodeBusy) return@TextButton
                                    passwordCodeBusy = true
                                    passwordMessage = null
                                    passwordError = null
                                    scope.launch {
                                        try {
                                            passwordMessage = api.requestPasswordCode()
                                        } catch (exception: Exception) {
                                            passwordError = exception.message ?: "验证码发送失败。"
                                        } finally {
                                            passwordCodeBusy = false
                                        }
                                    }
                                },
                                enabled = !passwordCodeBusy,
                            ) {
                                if (passwordCodeBusy) {
                                    CircularProgressIndicator(Modifier.size(16.dp), strokeWidth = 2.dp)
                                } else {
                                    Text("获取验证码")
                                }
                            }
                        }
                        Spacer(Modifier.height(4.dp))
                        Text(
                            "修改密码同样需要邮箱验证码；若站点关闭了验证，可留空直接提交。",
                            style = MaterialTheme.typography.labelSmall,
                            color = MaterialTheme.colorScheme.outline,
                        )
                        passwordMessage?.let {
                            Spacer(Modifier.height(6.dp))
                            Text(it, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.primary)
                        }
                        passwordError?.let {
                            Spacer(Modifier.height(6.dp))
                            Text(it, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.error)
                        }
                        Spacer(Modifier.height(10.dp))
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.End) {
                            Button(
                                onClick = {
                                    if (passwordBusy) return@Button
                                    if (oldPassword.isBlank()) {
                                        passwordError = "请输入当前密码。"
                                        return@Button
                                    }
                                    if (newPassword.length < 8) {
                                        passwordError = "新密码至少需要 8 位。"
                                        return@Button
                                    }
                                    if (newPassword != confirmPassword) {
                                        passwordError = "两次输入的新密码不一致。"
                                        return@Button
                                    }
                                    passwordBusy = true
                                    passwordMessage = null
                                    passwordError = null
                                    scope.launch {
                                        try {
                                            passwordMessage = api.changePassword(
                                                oldPassword = oldPassword,
                                                newPassword = newPassword,
                                                confirm = confirmPassword,
                                                code = passwordCode,
                                            )
                                            oldPassword = ""
                                            newPassword = ""
                                            confirmPassword = ""
                                            passwordCode = ""
                                        } catch (exception: Exception) {
                                            passwordError = exception.message ?: "密码修改失败。"
                                        } finally {
                                            passwordBusy = false
                                        }
                                    }
                                },
                                enabled = !passwordBusy,
                            ) {
                                if (passwordBusy) {
                                    CircularProgressIndicator(
                                        Modifier.size(16.dp),
                                        strokeWidth = 2.dp,
                                        color = MaterialTheme.colorScheme.onPrimary,
                                    )
                                } else {
                                    Text("更新密码")
                                }
                            }
                        }
                    }
                }
            }

            item {
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(24.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceContainerLow),
                ) {
                    Column(modifier = Modifier.padding(18.dp)) {
                        Text(
                            "个人简介",
                            style = MaterialTheme.typography.titleSmall,
                            fontWeight = FontWeight.Bold,
                        )
                        Spacer(Modifier.height(8.dp))
                        OutlinedTextField(
                            value = bio,
                            onValueChange = { bio = it.take(500) },
                            placeholder = { Text("介绍一下你自己吧") },
                            minLines = 4,
                            maxLines = 8,
                            shape = RoundedCornerShape(16.dp),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        bioMessage?.let {
                            Spacer(Modifier.height(6.dp))
                            Text(it, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.primary)
                        }
                        bioError?.let {
                            Spacer(Modifier.height(6.dp))
                            Text(it, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.error)
                        }
                        Spacer(Modifier.height(10.dp))
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.End) {
                            Button(
                                onClick = {
                                    if (bioBusy) return@Button
                                    bioBusy = true
                                    bioMessage = null
                                    bioError = null
                                    scope.launch {
                                        try {
                                            val updated = api.updateProfile(
                                                bio = bio.trim(),
                                                showOfficialBadge = profile.showOfficialBadge,
                                                notifyComment = profile.notifyComment,
                                                notifyMention = profile.notifyMention,
                                                notifyMessage = profile.notifyMessage,
                                                notifySystem = profile.notifySystem,
                                                notifyEmail = profile.notifyEmail,
                                                showFollowing = profile.showFollowing,
                                                showFollowers = profile.showFollowers,
                                            )
                                            applyUser(updated)
                                            bioMessage = "简介已保存"
                                        } catch (exception: Exception) {
                                            bioError = exception.message ?: "保存失败。"
                                        } finally {
                                            bioBusy = false
                                        }
                                    }
                                },
                                enabled = !bioBusy,
                            ) {
                                if (bioBusy) {
                                    CircularProgressIndicator(
                                        Modifier.size(16.dp),
                                        strokeWidth = 2.dp,
                                        color = MaterialTheme.colorScheme.onPrimary,
                                    )
                                } else {
                                    Text("保存简介")
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}
