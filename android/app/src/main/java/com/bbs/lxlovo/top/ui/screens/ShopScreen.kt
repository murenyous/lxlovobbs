package com.bbs.lxlovo.top.ui.screens

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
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
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.ArrowBack
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilledTonalButton
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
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
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.ui.unit.dp
import com.bbs.lxlovo.top.data.ApiClient
import com.bbs.lxlovo.top.data.MarketOrder
import com.bbs.lxlovo.top.data.MarketProduct
import com.bbs.lxlovo.top.data.MembershipPrice
import com.bbs.lxlovo.top.data.MembershipTier
import com.bbs.lxlovo.top.data.ShopData
import com.bbs.lxlovo.top.data.User
import com.bbs.lxlovo.top.ui.ErrorBox
import com.bbs.lxlovo.top.ui.parseColor
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ShopScreen(
    api: ApiClient,
    currentUserId: Int?,
    onBack: () -> Unit,
    onUserUpdated: (User) -> Unit,
    modifier: Modifier = Modifier,
) {
    var tab by remember { mutableStateOf("membership") }
    var data by remember { mutableStateOf<ShopData?>(null) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var message by remember { mutableStateOf<String?>(null) }
    var buying by remember { mutableStateOf(0) }
    var confirmPrice by remember { mutableStateOf<MembershipPrice?>(null) }
    var buyTarget by remember { mutableStateOf<MarketProduct?>(null) }
    var creating by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()

    suspend fun reload() {
        try {
            data = api.shop()
            error = null
        } catch (exception: Exception) {
            error = exception.message ?: "商城加载失败。"
        } finally {
            loading = false
        }
    }

    LaunchedEffect(Unit) { reload() }
    BackHandler(onBack = onBack)

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("商城") },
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
        Column(Modifier.fillMaxSize().padding(padding)) {
            when {
                loading -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator() }
                error != null -> ErrorBox(error!!) { scope.launch { loading = true; reload() } }
                else -> {
                    message?.let { Text(it, modifier = Modifier.padding(horizontal = 16.dp, vertical = 4.dp), color = MaterialTheme.colorScheme.primary) }
                    when (tab) {
                                                "membership" -> MembershipTab(data, buying) { price ->
                            confirmPrice = price
                        }
"orders" -> OrdersTab(api, currentUserId, data?.orders.orEmpty()) { scope.launch { reload() } }
                        else -> {
                            val products = if (tab == "official") data?.official.orEmpty() else data?.market.orEmpty()
                            LazyColumn(
                                contentPadding = PaddingValues(12.dp),
                                verticalArrangement = Arrangement.spacedBy(10.dp),
                            ) {
                                if (tab == "market") {
                                    item { Button(onClick = { creating = true }, modifier = Modifier.fillMaxWidth()) { Text("发布我的商品") } }
                                }
                                items(products, key = { it.id }) { product ->
                                    MarketCard(product) { buyTarget = product }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    confirmPrice?.let { price ->
        AlertDialog(
            onDismissRequest = { if (buying == 0) confirmPrice = null },
            title = { Text("确认购买") },
            text = { Text("确认使用 ${price.price} 金币购买 ${price.label} 吗？") },
            confirmButton = {
                Button(
                    enabled = buying == 0,
                    onClick = {
                        scope.launch {
                            buying = price.id
                            try {
                                onUserUpdated(api.buyMembership(price.id))
                                message = "购买成功。"
                                confirmPrice = null
                                reload()
                            } catch (e: Exception) {
                                message = e.message
                            } finally {
                                buying = 0
                            }
                        }
                    },
                ) { Text(if (buying == price.id) "购买中…" else "确认购买") }
            },
            dismissButton = { TextButton(onClick = { confirmPrice = null }, enabled = buying == 0) { Text("取消") } },
        )
    }

    buyTarget?.let { product ->
        BuyDialog(product, data?.coins ?: 0, onDismiss = { buyTarget = null }) { quantity, name, phone, address, note ->
            scope.launch {
                try {
                    api.marketOrder(product.id, quantity, name, phone, address, note)
                    message = "下单成功，金币已托管。"
                    buyTarget = null
                    tab = "orders"
                    reload()
                } catch (e: Exception) {
                    message = e.message
                }
            }
        }
    }
    if (creating) {
        CreateDialog(onDismiss = { creating = false }) { title, description, price ->
            scope.launch {
                try {
                    api.createMarketProduct(title, description, price, 1, "", false, false, false)
                    message = "商品已提交 AI 审核。"
                    creating = false
                    reload()
                } catch (e: Exception) {
                    message = e.message
                }
            }
        }
    }
}

@Composable
private fun MembershipTab(data: ShopData?, buying: Int, onBuy: (MembershipPrice) -> Unit) {
    LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        item {
            Surface(shape = RoundedCornerShape(20.dp), color = MaterialTheme.colorScheme.primaryContainer) {
                Row(Modifier.fillMaxWidth().padding(16.dp), verticalAlignment = Alignment.CenterVertically) {
                    Column(Modifier.weight(1f)) {
                        Text("我的金币", style = MaterialTheme.typography.labelSmall)
                        Text("${data?.coins ?: 0}", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Black)
                    }
                    data?.membership?.takeIf { it.active }?.let { Text(it.label, color = parseColor(it.color), fontWeight = FontWeight.Bold) }
                }
            }
        }
        items(data?.tiers.orEmpty(), key = { it.code }) { tier -> MembershipTierCard(tier, data?.coins ?: 0, buying, onBuy) }
    }
}

@Composable
private fun MembershipTierCard(tier: MembershipTier, coins: Int, buying: Int, onBuy: (MembershipPrice) -> Unit) {
    val color = parseColor(tier.badgeColor)
    var expanded by remember { mutableStateOf(false) }
    Surface(
        shape = RoundedCornerShape(28.dp),
        color = MaterialTheme.colorScheme.surfaceContainerLow,
        border = androidx.compose.foundation.BorderStroke(1.dp, color.copy(alpha = 0.28f)),
    ) {
        Column(Modifier.padding(18.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Column(Modifier.weight(1f)) {
                    Text(tier.name, style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Black, color = color)
                    Text("签到奖励 ${tier.multiplier} 倍", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Surface(shape = RoundedCornerShape(50), color = color.copy(alpha = 0.14f)) {
                    Text("${tier.multiplier}x", modifier = Modifier.padding(horizontal = 12.dp, vertical = 7.dp), color = color, fontWeight = FontWeight.Black)
                }
                TextButton(onClick = { expanded = !expanded }) { Text(if (expanded) "收起" else "展开") }
            }
            if (expanded) {
            Spacer(Modifier.height(12.dp))
            tier.prices.chunked(2).forEach { row ->
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    row.forEach { price ->
                        Surface(Modifier.weight(1f), shape = RoundedCornerShape(18.dp), color = MaterialTheme.colorScheme.surfaceContainerHigh) {
                            Column(Modifier.padding(11.dp)) {
                                Text(price.label, style = MaterialTheme.typography.labelSmall)
                                Text("${price.price} 金币", color = color, fontWeight = FontWeight.Black, style = MaterialTheme.typography.titleMedium)
                                Spacer(Modifier.height(4.dp))
                                FilledTonalButton(
                                    onClick = { onBuy(price) },
                                    enabled = buying == 0 && coins >= price.price,
                                    modifier = Modifier.fillMaxWidth(),
                                    contentPadding = PaddingValues(vertical = 0.dp, horizontal = 8.dp),
                                    colors = ButtonDefaults.filledTonalButtonColors(
                                        containerColor = color.copy(alpha = 0.16f),
                                        contentColor = color,
                                    ),
                                ) {
                                    if (buying == price.id) CircularProgressIndicator(Modifier.size(14.dp), strokeWidth = 2.dp) else Text("购买")
                                }
                            }
                        }
                    }
                    if (row.size == 1) Spacer(Modifier.weight(1f))
                }
                Spacer(Modifier.height(8.dp))
            }
            }
        }
    }
}

@Composable
private fun MarketCard(product: MarketProduct, onBuy: () -> Unit) {
    Surface(shape = RoundedCornerShape(18.dp), color = MaterialTheme.colorScheme.surfaceContainerLow) {
        Column(Modifier.fillMaxWidth().padding(14.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Column(Modifier.weight(1f)) {
                    Text(product.title, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.bodyLarge)
                    Text(if (product.official) "官方" else product.sellerName, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.outline)
                }
                Text("${product.price} 金币", color = MaterialTheme.colorScheme.primary, fontWeight = FontWeight.Bold)
            }
            Spacer(Modifier.height(6.dp))
            Text(product.description, style = MaterialTheme.typography.bodySmall, maxLines = 3)
            Row(Modifier.fillMaxWidth().padding(top = 8.dp), verticalAlignment = Alignment.CenterVertically) {
                Text("库存 ${product.stock}", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.outline)
                Spacer(Modifier.weight(1f))
                TextButton(onClick = onBuy) { Text("购买") }
            }
        }
    }
}

@Composable
private fun OrdersTab(api: ApiClient, currentUserId: Int?, orders: List<MarketOrder>, onChanged: () -> Unit) {
    val scope = rememberCoroutineScope()
    LazyColumn(contentPadding = PaddingValues(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
        items(orders, key = { it.id }) { order ->
            Surface(shape = RoundedCornerShape(16.dp), color = MaterialTheme.colorScheme.surfaceContainerLow) {
                Column(Modifier.fillMaxWidth().padding(12.dp)) {
                    Row { Text(order.title, fontWeight = FontWeight.Bold, modifier = Modifier.weight(1f)); Text(order.status, style = MaterialTheme.typography.labelSmall) }
                    Text("订单 #${order.id} · ${order.total} 金币", style = MaterialTheme.typography.labelSmall)
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        if (order.status == "pending" && order.sellerId == currentUserId && order.sellerId != 0) {
                            TextButton(onClick = { scope.launch { runCatching { api.marketAction(order.id, "ship") }; onChanged() } }) { Text("标记发货") }
                        }
                        if (order.status == "pending" && order.buyerId == currentUserId) {
                            TextButton(onClick = { scope.launch { runCatching { api.marketAction(order.id, "cancel") }; onChanged() } }) { Text("取消") }
                        }
                        if (order.status == "shipped" && order.buyerId == currentUserId) {
                            TextButton(onClick = { scope.launch { runCatching { api.marketAction(order.id, "receive") }; onChanged() } }) { Text("确认收货") }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun BuyDialog(product: MarketProduct, coins: Int, onDismiss: () -> Unit, onConfirm: (Int, String, String, String, String) -> Unit) {
    var quantity by remember { mutableStateOf("1") }
    var name by remember { mutableStateOf("") }
    var phone by remember { mutableStateOf("") }
    var address by remember { mutableStateOf("") }
    var note by remember { mutableStateOf("") }
    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("购买 ${product.title}") },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                Text("单价 ${product.price} 金币，余额 $coins")
                OutlinedTextField(quantity, { quantity = it.filter(Char::isDigit) }, label = { Text("数量") }, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number))
                if (product.requiresName) OutlinedTextField(name, { name = it }, label = { Text("姓名") })
                if (product.requiresPhone) OutlinedTextField(phone, { phone = it }, label = { Text("手机号") }, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone))
                if (product.requiresAddress) OutlinedTextField(address, { address = it }, label = { Text("收货地址") })
                OutlinedTextField(note, { note = it }, label = { Text("备注（可选）") })
            }
        },
        confirmButton = { TextButton(onClick = { onConfirm(quantity.toIntOrNull() ?: 1, name, phone, address, note) }) { Text("确认下单") } },
        dismissButton = { TextButton(onClick = onDismiss) { Text("取消") } },
    )
}

@Composable
private fun CreateDialog(onDismiss: () -> Unit, onConfirm: (String, String, Int) -> Unit) {
    var title by remember { mutableStateOf("") }
    var description by remember { mutableStateOf("") }
    var price by remember { mutableStateOf("") }
    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("发布商品") },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                OutlinedTextField(title, { title = it }, label = { Text("标题") })
                OutlinedTextField(description, { description = it }, label = { Text("描述") }, minLines = 3)
                OutlinedTextField(price, { price = it.filter(Char::isDigit) }, label = { Text("价格（金币）") }, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number))
                Text("提交后会先经过 AI 审核。", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.outline)
            }
        },
        confirmButton = { TextButton(onClick = { onConfirm(title, description, price.toIntOrNull() ?: 0) }) { Text("提交") } },
        dismissButton = { TextButton(onClick = onDismiss) { Text("取消") } },
    )
}
