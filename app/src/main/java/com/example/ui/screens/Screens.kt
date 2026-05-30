package com.example.ui.screens

import android.content.Intent
import android.net.Uri
import android.widget.Toast
import androidx.compose.animation.*
import androidx.compose.foundation.*
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.example.data.model.Comment
import com.example.data.model.Manhwa
import com.example.ui.viewmodel.MangataViewModel
import com.example.ui.viewmodel.UiState

// Theme Colors Mapped 100% to User Web Config
val MangataBackground = Color(0xFF131313)
val MangataSurface = Color(0xFF201F1F)
val MangataSurfaceHigh = Color(0xFF2A2A2A)
val MangataPrimary = Color(0xFFFFB693)
val MangataPrimaryContainer = Color(0xFFFF6B00)
val MangataText = Color(0xFFE5E2E1)
val MangataSubText = Color(0xFFE2BFB0)

sealed class Screen {
    object Home : Screen()
    object Auth : Screen()
    data class Detail(val manhwaId: Int) : Screen()
    data class Reader(val chapterId: Int) : Screen()
    object Profile : Screen()
    object Explore : Screen()
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun MangataAppContent(
    viewModel: MangataViewModel,
    modifier: Modifier = Modifier
) {
    val context = LocalContext.current
    val user by viewModel.currentUserState.collectAsState()
    val forcedUpdate by viewModel.forcedUpdateState.collectAsState()
    var currentScreen by remember { mutableStateOf<Screen>(Screen.Home) }

    // Forced Update Barrier Check
    if (forcedUpdate != null && forcedUpdate!!.active == 1) {
        ForcedUpdateScreen(forcedUpdate = forcedUpdate!!) {
            viewModel.checkForcedUpdate()
        }
        return
    }

    Scaffold(
        containerColor = MangataBackground,
        topBar = {
            TopAppBar(
                title = {
                    Text(
                        text = "مانگاتا • MANGATA",
                        color = MangataPrimary,
                        fontSize = 18.sp,
                        fontWeight = FontWeight.Bold,
                        fontFamily = FontFamily.SansSerif
                    )
                },
                navigationIcon = {
                    IconButton(onClick = { currentScreen = Screen.Home }) {
                        Icon(Icons.Default.Home, contentDescription = "Home", tint = MangataPrimary)
                    }
                },
                actions = {
                    IconButton(onClick = { currentScreen = Screen.Explore }) {
                        Icon(Icons.Default.Search, contentDescription = "Search", tint = MangataText)
                    }
                    IconButton(onClick = { currentScreen = Screen.Profile }) {
                        Icon(Icons.Default.Person, contentDescription = "Profile", tint = MangataText)
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(containerColor = MangataBackground)
            )
        },
        bottomBar = {
            NavigationBar(
                containerColor = MangataSurface,
                tonalElevation = 8.dp
            ) {
                NavigationBarItem(
                    selected = currentScreen is Screen.Home,
                    onClick = { currentScreen = Screen.Home },
                    icon = { Icon(Icons.Default.Home, contentDescription = "Home") },
                    label = { Text("خانه", fontSize = 11.sp) },
                    colors = NavigationBarItemDefaults.colors(
                        selectedIconColor = MangataBackground,
                        selectedTextColor = MangataPrimary,
                        indicatorColor = MangataPrimary,
                        unselectedIconColor = MangataText.copy(alpha = 0.6f),
                        unselectedTextColor = MangataText.copy(alpha = 0.6f)
                    )
                )
                NavigationBarItem(
                    selected = currentScreen is Screen.Explore,
                    onClick = { currentScreen = Screen.Explore },
                    icon = { Icon(Icons.Default.Search, contentDescription = "Explore") },
                    label = { Text("ژانرها", fontSize = 11.sp) },
                    colors = NavigationBarItemDefaults.colors(
                        selectedIconColor = MangataBackground,
                        selectedTextColor = MangataPrimary,
                        indicatorColor = MangataPrimary,
                        unselectedIconColor = MangataText.copy(alpha = 0.6f),
                        unselectedTextColor = MangataText.copy(alpha = 0.6f)
                    )
                )
                NavigationBarItem(
                    selected = currentScreen is Screen.Profile,
                    onClick = { currentScreen = Screen.Profile },
                    icon = { Icon(Icons.Default.AccountBox, contentDescription = "Library") },
                    label = { Text("پروفایل", fontSize = 11.sp) },
                    colors = NavigationBarItemDefaults.colors(
                        selectedIconColor = MangataBackground,
                        selectedTextColor = MangataPrimary,
                        indicatorColor = MangataPrimary,
                        unselectedIconColor = MangataText.copy(alpha = 0.6f),
                        unselectedTextColor = MangataText.copy(alpha = 0.6f)
                    )
                )
            }
        }
    ) { innerPadding ->
        Box(
            modifier = Modifier
                .fillMaxSize()
                .padding(innerPadding)
                .background(MangataBackground)
        ) {
            when (val screen = currentScreen) {
                is Screen.Home -> HomeScreen(
                    viewModel = viewModel,
                    onNavigateToDetail = { id -> currentScreen = Screen.Detail(id) }
                )
                is Screen.Auth -> AuthScreen(
                    viewModel = viewModel,
                    onSuccess = { currentScreen = Screen.Home }
                )
                is Screen.Detail -> DetailScreen(
                    manhwaId = screen.manhwaId,
                    viewModel = viewModel,
                    onReadChapter = { chapId -> currentScreen = Screen.Reader(chapId) },
                    onBack = { currentScreen = Screen.Home },
                    onNavigateToAuth = { currentScreen = Screen.Auth }
                )
                is Screen.Reader -> ReaderScreen(
                    chapterId = screen.chapterId,
                    viewModel = viewModel,
                    onBack = { currentScreen = Screen.Home }
                )
                is Screen.Explore -> ExploreScreen(
                    viewModel = viewModel,
                    onNavigateToDetail = { id -> currentScreen = Screen.Detail(id) }
                )
                is Screen.Profile -> ProfileScreen(
                    viewModel = viewModel,
                    onNavigateToAuth = { currentScreen = Screen.Auth }
                )
            }
        }
    }
}

// -------------------------------------------------------------
// SCREEN 1: HOME PAGE CARD LAYOUTS
// -------------------------------------------------------------
@Composable
fun HomeScreen(
    viewModel: MangataViewModel,
    onNavigateToDetail: (Int) -> Unit
) {
    val manhwasState by viewModel.manhwasState.collectAsState()

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(20.dp)
    ) {
        // Hero Graphic Header Banner
        item {
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(200.dp)
                    .clip(RoundedCornerShape(16.dp))
                    .clickable { onNavigateToDetail(1) }
            ) {
                AsyncImage(
                    model = "https://lh3.googleusercontent.com/aida-public/AB6AXuAihcMxOk7EaF05ojKScR1Os49ZdyhFviuDK414g3gbbMXt9ove7958pcC9NHvTTgj4r-JslnHdpkZelh2KAHVMAoQh8RtimTT5HXlFD-clk0cDsc8Iqf8htsSNL0QXB7S8vmm3E-Gmjn9NQQKe9nfifg9MUcuG-xr06G-yZXFRUScyIPG_wZiFPCwoM_RXU2d-LJ5f266SK9PnsloMPw4icyut1OuXuM6cT7oGx1NMkRusJos3tUg2Ru4nTmOGGWtN5lq-eucD-9HE",
                    contentDescription = "Featured Solo Leveling",
                    modifier = Modifier.fillMaxSize(),
                    contentScale = ContentScale.Crop
                )
                Box(
                    modifier = Modifier
                        .fillMaxSize()
                        .background(
                            Brush.verticalGradient(
                                colors = listOf(Color.Transparent, Color.Black.copy(alpha = 0.9f))
                            )
                        )
                )
                Column(
                    modifier = Modifier
                        .align(Alignment.BottomEnd)
                        .padding(16.dp),
                    horizontalAlignment = Alignment.End
                ) {
                    Box(
                        modifier = Modifier
                            .background(MangataPrimaryContainer, RoundedCornerShape(4.dp))
                            .padding(horizontal = 8.dp, vertical = 2.dp)
                    ) {
                        Text("پیشنهادی ویژه", fontSize = 10.sp, color = Color.White, fontWeight = FontWeight.Bold)
                    }
                    Spacer(modifier = Modifier.height(6.dp))
                    Text(
                        text = "ظهور یک اسطوره",
                        color = Color.White,
                        fontSize = 20.sp,
                        fontWeight = FontWeight.Bold
                    )
                }
            }
        }

        // Fresh Catalog Grid Layout
        item {
            Text(
                text = "آخرین آثار تایید شده مَنگاتا",
                color = MangataPrimary,
                fontSize = 16.sp,
                fontWeight = FontWeight.Bold,
                textAlign = TextAlign.Right,
                modifier = Modifier.fillMaxWidth()
            )
        }

        when (val state = manhwasState) {
            is UiState.Loading -> {
                item {
                    Box(modifier = Modifier.fillMaxWidth().height(150.dp), contentAlignment = Alignment.Center) {
                        CircularProgressIndicator(color = MangataPrimary)
                    }
                }
            }
            is UiState.Success -> {
                val list = state.data
                items(list.chunked(2)) { pair ->
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(16.dp)
                    ) {
                        pair.forEach { manhwa ->
                            Box(
                                modifier = Modifier
                                    .weight(1f)
                                    .clip(RoundedCornerShape(12.dp))
                                    .background(MangataSurface)
                                    .clickable { onNavigateToDetail(manhwa.id) }
                                    .padding(8.dp)
                            ) {
                                Column(horizontalAlignment = Alignment.End) {
                                    Box(
                                        modifier = Modifier
                                            .fillMaxWidth()
                                            .height(180.dp)
                                            .clip(RoundedCornerShape(8.dp))
                                    ) {
                                        AsyncImage(
                                            model = manhwa.cover_url,
                                            contentDescription = manhwa.title,
                                            modifier = Modifier.fillMaxSize(),
                                            contentScale = ContentScale.Crop
                                        )
                                        Box(
                                            modifier = Modifier
                                                .align(Alignment.TopEnd)
                                                .padding(6.dp)
                                                .background(Color.Black.copy(alpha = 0.8f), RoundedCornerShape(4.dp))
                                                .padding(horizontal = 6.dp, vertical = 2.dp)
                                        ) {
                                            Text(manhwa.status_text, color = MangataPrimary, fontSize = 9.sp)
                                        }
                                    }
                                    Spacer(modifier = Modifier.height(8.dp))
                                    Text(
                                        text = manhwa.title,
                                        color = MangataText,
                                        fontSize = 13.sp,
                                        fontWeight = FontWeight.Bold,
                                        maxLines = 1,
                                        overflow = TextOverflow.Ellipsis,
                                        textAlign = TextAlign.Right,
                                        modifier = Modifier.fillMaxWidth()
                                    )
                                    Text(
                                        text = manhwa.genre,
                                        color = MangataSubText,
                                        fontSize = 11.sp,
                                        textAlign = TextAlign.Right,
                                        modifier = Modifier.fillMaxWidth()
                                    )
                                }
                            }
                        }
                        if (pair.size < 2) {
                            Spacer(modifier = Modifier.weight(1f))
                        }
                    }
                }
            }
            is UiState.Error -> {
                item {
                    Text(
                        text = "خطا در تنظیم و لود مانهواها. لطفا اتصال را چک کنید.",
                        color = Color.Red,
                        fontSize = 14.sp,
                        textAlign = TextAlign.Center,
                        modifier = Modifier.fillMaxWidth()
                    )
                }
            }
            else -> {}
        }
    }
}

// -------------------------------------------------------------
// SCREEN 2: AUTH SHEET SCREEN (AuthScreen)
// -------------------------------------------------------------
@Composable
fun AuthScreen(
    viewModel: MangataViewModel,
    onSuccess: () -> Unit
) {
    var isLoginMode by remember { mutableStateOf(true) }
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var errors by remember { mutableStateOf<String?>(null) }
    var isLoading by remember { mutableStateOf(false) }

    Box(
        modifier = Modifier
            .fillMaxSize()
            .padding(24.dp),
        contentAlignment = Alignment.Center
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .background(MangataSurface, RoundedCornerShape(16.dp))
                .border(1.dp, MangataPrimary.copy(alpha = 0.2f), RoundedCornerShape(16.dp))
                .padding(24.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(16.dp)
        ) {
            Icon(Icons.Default.AccountCircle, contentDescription = "Auth", tint = MangataPrimary, modifier = Modifier.size(54.dp))
            
            Text(
                text = if (isLoginMode) "ورود به حساب کاربری" else "ثبت نام حساب جدید",
                color = MangataText,
                fontSize = 20.sp,
                fontWeight = FontWeight.Bold
            )

            OutlinedTextField(
                value = email,
                onValueChange = { email = it },
                label = { Text("ایمیل / نام کاربری", color = MangataSubText) },
                singleLine = true,
                colors = OutlinedTextFieldDefaults.colors(
                    focusedTextColor = MangataText,
                    unfocusedTextColor = MangataText,
                    focusedBorderColor = MangataPrimary,
                    unfocusedBorderColor = MangataText.copy(alpha = 0.3f)
                ),
                modifier = Modifier.fillMaxWidth()
            )

            OutlinedTextField(
                value = password,
                onValueChange = { password = it },
                label = { Text("رمز عبور", color = MangataSubText) },
                singleLine = true,
                visualTransformation = PasswordVisualTransformation(),
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                colors = OutlinedTextFieldDefaults.colors(
                    focusedTextColor = MangataText,
                    unfocusedTextColor = MangataText,
                    focusedBorderColor = MangataPrimary,
                    unfocusedBorderColor = MangataText.copy(alpha = 0.3f)
                ),
                modifier = Modifier.fillMaxWidth()
            )

            if (errors != null) {
                Text(errors!!, color = Color.Red, fontSize = 12.sp, textAlign = TextAlign.Center)
            }

            Button(
                onClick = {
                    if (email.isEmpty() || password.isEmpty()) {
                        errors = "لطفا تمام فیلدها را وارد کنید."
                        return@Button
                    }
                    isLoading = true
                    errors = null
                    if (isLoginMode) {
                        viewModel.loginUser(email, password) { err ->
                            isLoading = false
                            if (err == null) onSuccess() else errors = err
                        }
                    } else {
                        viewModel.registerUser(email, password) { err ->
                            isLoading = false
                            if (err == null) onSuccess() else errors = err
                        }
                    }
                },
                colors = ButtonDefaults.buttonColors(containerColor = MangataPrimaryContainer),
                shape = RoundedCornerShape(8.dp),
                modifier = Modifier.fillMaxWidth()
            ) {
                if (isLoading) {
                    CircularProgressIndicator(size = 20.dp, color = Color.White)
                } else {
                    Text("ورود و تایید اطلاعات", color = Color.White, fontWeight = FontWeight.Bold)
                }
            }

            TextButton(
                onClick = { isLoginMode = !isLoginMode; errors = null }
            ) {
                Text(
                    text = if (isLoginMode) "حساب کاربری ندارید؟ ثبت نام کنید" else "ثبت نام کرده اید؟ وارد شوید",
                    color = MangataPrimary,
                    fontSize = 12.sp
                )
            }
        }
    }
}

// -------------------------------------------------------------
// SCREEN 3: DETAILS & READ REAL CHAPTERS
// -------------------------------------------------------------
@Composable
fun DetailScreen(
    manhwaId: Int,
    viewModel: MangataViewModel,
    onReadChapter: (Int) -> Unit,
    onBack: () -> Unit,
    onNavigateToAuth: () -> Unit
) {
    val detailState by viewModel.detailState.collectAsState()
    val isFav by viewModel.isFavorited.collectAsState()
    val comments by viewModel.commentsState.collectAsState()
    val currentUser by viewModel.currentUserState.collectAsState()

    var commentText by remember { mutableStateOf("") }
    var rating by remember { mutableStateOf(5) }

    LaunchedEffect(manhwaId) {
        viewModel.loadManhwaDetail(manhwaId)
    }

    when (val state = detailState) {
        is UiState.Loading -> {
            Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = MangataPrimary)
            }
        }
        is UiState.Success -> {
            val d = state.data
            LazyColumn(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(16.dp),
                verticalArrangement = Arrangement.spacedBy(16.dp),
                horizontalAlignment = Alignment.End
            ) {
                // Back button
                item {
                    IconButton(onClick = onBack) {
                        Icon(Icons.Default.ArrowBack, contentDescription = "Back", tint = MangataPrimary)
                    }
                }

                // Title Cover & Favorites actions
                item {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(16.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Box(
                            modifier = Modifier
                                .weight(1f)
                                .background(MangataSurface, RoundedCornerShape(12.dp))
                                .padding(12.dp)
                        ) {
                            Column(horizontalAlignment = Alignment.End) {
                                Text(d.title, color = MangataText, fontSize = 20.sp, fontWeight = FontWeight.Bold, textAlign = TextAlign.Right)
                                Text(text = "نویسنده: ${d.author ?: "نامشخص"}", color = MangataSubText, fontSize = 12.sp)
                                Text(text = "ژانر: ${d.genre}", color = MangataSubText, fontSize = 12.sp)
                                Spacer(modifier = Modifier.height(12.dp))
                                
                                Button(
                                    onClick = {
                                        if (currentUser == null) {
                                            onNavigateToAuth()
                                        } else {
                                            viewModel.toggleFavorite(manhwaId)
                                        }
                                    },
                                    colors = ButtonDefaults.buttonColors(containerColor = MangataSurfaceHigh),
                                    shape = RoundedCornerShape(8.dp),
                                    modifier = Modifier.fillMaxWidth()
                                ) {
                                    Icon(
                                        if (isFav) Icons.Default.Favorite else Icons.Default.FavoriteBorder,
                                        contentDescription = "Fav",
                                        tint = MangataPrimary
                                    )
                                    Spacer(modifier = Modifier.width(6.dp))
                                    Text(if (isFav) "نشانه‌گذاری شده" else "نشانه‌گذاری اثر", fontSize = 11.sp, color = MangataText)
                                }
                            }
                        }
                        AsyncImage(
                            model = d.cover_url,
                            contentDescription = d.title,
                            modifier = Modifier
                                .size(110.dp, 160.dp)
                                .clip(RoundedCornerShape(8.dp)),
                            contentScale = ContentScale.Crop
                        )
                    }
                }

                // Summary
                item {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .background(MangataSurface, RoundedCornerShape(12.dp))
                            .padding(16.dp),
                        horizontalAlignment = Alignment.End
                    ) {
                        Text("خلاصه داستان تایید شده", color = MangataPrimary, fontSize = 14.sp, fontWeight = FontWeight.Bold)
                        Spacer(modifier = Modifier.height(8.dp))
                        Text(d.summary ?: "خلاصه توسط مترجم تایید نشده است.", color = MangataText, fontSize = 12.sp, textAlign = TextAlign.Right, lineHeight = 18.sp)
                    }
                }

                // Chapters list header
                item {
                    Text("فصل‌های منتشر شده", color = MangataPrimary, fontSize = 14.sp, fontWeight = FontWeight.Bold)
                }

                // Lazy Chapters list
                if (d.chapters.isEmpty()) {
                    item {
                        Text("هیچ فصلی منتشر نشده است.", color = MangataSubText, fontSize = 11.sp)
                    }
                } else {
                    items(d.chapters) { chap ->
                        Box(
                            modifier = Modifier
                                .fillMaxWidth()
                                .background(MangataSurface, RoundedCornerShape(8.dp))
                                .clickable { onReadChapter(chap.id) }
                                .padding(14.dp)
                        ) {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Icon(Icons.Default.PlayArrow, contentDescription = "Read", tint = MangataPrimary)
                                Column(horizontalAlignment = Alignment.End) {
                                    Text("چپتر ${chap.chapter_number}: ${chap.title}", color = MangataText, fontSize = 13.sp, fontWeight = FontWeight.Bold)
                                    Text(if (chap.is_vip == 1) "مخصوص اعضای ویژه VIP" else "رایگان", color = MangataSubText, fontSize = 11.sp)
                                }
                            }
                        }
                    }
                }

                // Critique Box
                item {
                    Text("نقد و نظرات کاربران", color = MangataPrimary, fontSize = 14.sp, fontWeight = FontWeight.Bold)
                }

                item {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .background(MangataSurface, RoundedCornerShape(12.dp))
                            .padding(16.dp),
                        horizontalAlignment = Alignment.End,
                        verticalArrangement = Arrangement.spacedBy(8.dp)
                    ) {
                        OutlinedTextField(
                            value = commentText,
                            onValueChange = { commentText = it },
                            placeholder = { Text("ثبت نظر واقعی شما در دیتابیس...", color = MangataSubText, fontSize = 12.sp) },
                            colors = OutlinedTextFieldDefaults.colors(
                                focusedTextColor = MangataText,
                                unfocusedTextColor = MangataText,
                                focusedBorderColor = MangataPrimary,
                                unfocusedBorderColor = MangataText.copy(alpha = 0.3f)
                            ),
                            modifier = Modifier.fillMaxWidth()
                        )

                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            Button(
                                onClick = {
                                    if (currentUser == null) {
                                        onNavigateToAuth()
                                    } else {
                                        viewModel.submitComment(manhwaId, rating, commentText) { success ->
                                            if (success) commentText = ""
                                        }
                                    }
                                },
                                colors = ButtonDefaults.buttonColors(containerColor = MangataPrimaryContainer),
                                shape = RoundedCornerShape(4.dp)
                            ) {
                                Text("ارسال دیدگاه", color = Color.White, fontSize = 11.sp)
                            }

                            Spacer(modifier = Modifier.weight(1f))

                            Text("امتیاز: $rating ستاره", color = MangataPrimary, fontSize = 11.sp)
                        }
                    }
                }

                // Render submitted views on app
                if (comments.isEmpty()) {
                    item {
                        Text("هیچ دیدگاهی برای این اثر ثبت نشده است.", color = MangataSubText, fontSize = 11.sp)
                    }
                } else {
                    items(comments) { comment ->
                        Box(
                            modifier = Modifier
                                .fillMaxWidth()
                                .background(MangataSurfaceHigh, RoundedCornerShape(8.dp))
                                .padding(12.dp)
                        ) {
                            Column(horizontalAlignment = Alignment.End) {
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween
                                ) {
                                    Text("${comment.rating} ستاره", color = MangataPrimary, fontSize = 10.sp)
                                    Text(comment.email, color = MangataSubText, fontSize = 11.sp, fontWeight = FontWeight.Bold)
                                }
                                Spacer(modifier = Modifier.height(4.dp))
                                Text(comment.comment_text, color = MangataText, fontSize = 12.sp, textAlign = TextAlign.Right)
                            }
                        }
                    }
                }
            }
        }
        is UiState.Error -> {
            Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                Text(state.message, color = Color.Red, fontSize = 14.sp)
            }
        }
        else -> {}
    }
}

// -------------------------------------------------------------
// SCREEN 4: CHAPTER VISUAL SEQUENTIAL READER
// -------------------------------------------------------------
@Composable
fun ReaderScreen(
    chapterId: Int,
    viewModel: MangataViewModel,
    onBack: () -> Unit
) {
    val chapState by viewModel.chapterState.collectAsState()

    LaunchedEffect(chapterId) {
        viewModel.loadChapterDetail(chapterId)
    }

    when (val state = chapState) {
        is UiState.Loading -> {
            Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = MangataPrimary)
            }
        }
        is UiState.Success -> {
            val d = state.data
            Column(modifier = Modifier.fillMaxSize()) {
                // Top controls inline
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .background(MangataSurface)
                        .padding(12.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.SpaceBetween
                ) {
                    IconButton(onClick = onBack) {
                        Icon(Icons.Default.ArrowBack, contentDescription = "Exit Reader", tint = MangataPrimary)
                    }
                    Column(horizontalAlignment = Alignment.End) {
                        Text("فصل ${d.chapter_number}: ${d.title}", color = MangataText, fontSize = 13.sp, fontWeight = FontWeight.Bold)
                    }
                }

                // Sequential webtoon images strip
                LazyColumn(modifier = Modifier.fillMaxSize().weight(1f)) {
                    if (d.pages.isEmpty()) {
                        item {
                            Box(modifier = Modifier.fillMaxWidth().height(200.dp), contentAlignment = Alignment.Center) {
                                Text("هیچ فریمی بارگذاری نشد.", color = Color.Red, fontSize = 12.sp)
                            }
                        }
                    } else {
                        items(d.pages) { pageUrl ->
                            AsyncImage(
                                model = pageUrl,
                                contentDescription = "Page content",
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .wrapContentHeight(),
                                contentScale = ContentScale.FillWidth
                            )
                        }
                    }
                }
            }
        }
        is UiState.Error -> {
            Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                Text(state.message, color = Color.Red, fontSize = 14.sp)
            }
        }
        else -> {}
    }
}

// -------------------------------------------------------------
// SCREEN 5: BENTO EXPLORE SCREEN (ExploreScreen)
// -------------------------------------------------------------
@Composable
fun ExploreScreen(
    viewModel: MangataViewModel,
    onNavigateToDetail: (Int) -> Unit
) {
    var searchVal by remember { mutableStateOf("") }
    val manhwasState by viewModel.manhwasState.collectAsState()

    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
        horizontalAlignment = Alignment.End
    ) {
        OutlinedTextField(
            value = searchVal,
            onValueChange = { searchVal = it },
            placeholder = { Text("جستجو بر اساس عنوان، ژانر یا نویسنده...", color = MangataSubText, fontSize = 12.sp) },
            colors = OutlinedTextFieldDefaults.colors(
                focusedTextColor = MangataText,
                unfocusedTextColor = MangataText,
                focusedBorderColor = MangataPrimary,
                unfocusedBorderColor = MangataText.copy(alpha = 0.3f)
            ),
            modifier = Modifier.fillMaxWidth()
        )

        Text("ژانرهای محبوب", color = MangataPrimary, fontSize = 14.sp, fontWeight = FontWeight.Bold)

        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            Button(
                onClick = { searchVal = "اکشن" },
                colors = ButtonDefaults.buttonColors(containerColor = MangataSurface),
                modifier = Modifier.weight(1f)
            ) { Text("اکشن", fontSize = 11.sp, color = MangataText) }

            Button(
                onClick = { searchVal = "فانتزی" },
                colors = ButtonDefaults.buttonColors(containerColor = MangataSurface),
                modifier = Modifier.weight(1f)
            ) { Text("فانتزی", fontSize = 11.sp, color = MangataText) }

            Button(
                onClick = { searchVal = "عاشقانه" },
                colors = ButtonDefaults.buttonColors(containerColor = MangataSurface),
                modifier = Modifier.weight(1f)
            ) { Text("عاشقانه", fontSize = 11.sp, color = MangataText) }
        }

        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            when (val state = manhwasState) {
                is UiState.Success -> {
                    val filtered = state.data.filter {
                        it.title.contains(searchVal, ignoreCase = true) ||
                                it.genre.contains(searchVal, ignoreCase = true) ||
                                (it.author != null && it.author.contains(searchVal, ignoreCase = true))
                    }
                    items(filtered) { manhwa ->
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .background(MangataSurface, RoundedCornerShape(12.dp))
                                .clickable { onNavigateToDetail(manhwa.id) }
                                .padding(12.dp),
                            horizontalArrangement = Arrangement.spacedBy(16.dp),
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Column(
                                modifier = Modifier.weight(1f),
                                horizontalAlignment = Alignment.End
                            ) {
                                Text(manhwa.title, color = MangataText, fontSize = 14.sp, fontWeight = FontWeight.Bold)
                                Text(manhwa.genre, color = MangataSubText, fontSize = 12.sp)
                            }
                            AsyncImage(
                                model = manhwa.cover_url,
                                contentDescription = manhwa.title,
                                modifier = Modifier
                                    .size(50.dp, 75.dp)
                                    .clip(RoundedCornerShape(4.dp)),
                                contentScale = ContentScale.Crop
                            )
                        }
                    }
                }
                else -> {}
            }
        }
    }
}

// -------------------------------------------------------------
// SCREEN 6: USER PROFILE, WALLET & CACHE CLEANSING ACTIONS
// -------------------------------------------------------------
@Composable
fun ProfileScreen(
    viewModel: MangataViewModel,
    onNavigateToAuth: () -> Unit
) {
    val currentUser by viewModel.currentUserState.collectAsState()
    val context = LocalContext.current
    var chargeAmount by remember { mutableStateOf("") }
    var statusMessage by remember { mutableStateOf("") }

    LazyColumn(
        modifier = Modifier
            .fillMaxSize()
            .padding(16.dp),
        horizontalAlignment = Alignment.End,
        verticalArrangement = Arrangement.spacedBy(20.dp)
    ) {
        item {
            Text("حساب کاربری و کتابخانه", color = MangataPrimary, fontSize = 18.sp, fontWeight = FontWeight.Bold)
        }

        if (currentUser == null) {
            item {
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .background(MangataSurface, RoundedCornerShape(12.dp))
                        .padding(24.dp),
                    contentAlignment = Alignment.Center
                ) {
                    Column(horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.spacedBy(12.dp)) {
                        Text("وارد حساب کاربری خود نشده اید.", color = MangataText, fontSize = 13.sp)
                        Button(
                            onClick = onNavigateToAuth,
                            colors = ButtonDefaults.buttonColors(containerColor = MangataPrimaryContainer)
                        ) {
                            Text("ورود به حساب کاربری", color = Color.White)
                        }
                    }
                }
            }
        } else {
            val user = currentUser!!
            item {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .background(MangataSurface, RoundedCornerShape(12.dp))
                        .padding(16.dp),
                    horizontalAlignment = Alignment.End,
                    verticalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    Text("کارت کاربری طلایی", color = MangataPrimary, fontSize = 14.sp, fontWeight = FontWeight.Bold)
                    Text("ایمیل: ${user.email}", color = MangataText, fontSize = 13.sp)
                    Text(
                        "اعتبار VIP: " + if (!user.vip_expires.isNullOrEmpty()) "فعال تا ${user.vip_expires.split(" ")[0]}" else "غیرفعال",
                        color = MangataSubText,
                        fontSize = 12.sp
                    )
                    Text("کیف پول: ${user.balance.toInt()} تومان", color = MangataText, fontSize = 13.sp, fontWeight = FontWeight.Bold)
                }
            }

            // Wallet Recharge Real
            item {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .background(MangataSurface, RoundedCornerShape(12.dp))
                        .padding(16.dp),
                    horizontalAlignment = Alignment.End,
                    verticalArrangement = Arrangement.spacedBy(10.dp)
                ) {
                    Text("شارژ آنلاین حساب", color = MangataPrimary, fontSize = 14.sp, fontWeight = FontWeight.Bold)
                    OutlinedTextField(
                        value = chargeAmount,
                        onValueChange = { chargeAmount = it },
                        placeholder = { Text("مبلغ به تومان (مثال: ۵۰۰۰۰)", color = MangataSubText, fontSize = 12.sp) },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        colors = OutlinedTextFieldDefaults.colors(
                            focusedTextColor = MangataText,
                            unfocusedTextColor = MangataText,
                            focusedBorderColor = MangataPrimary
                        ),
                        modifier = Modifier.fillMaxWidth()
                    )

                    Button(
                        onClick = {
                            val amt = chargeAmount.toFloatOrNull()
                            if (amt == null || amt <= 0) {
                                statusMessage = "مبلغ وارد شده معتبر نیست."
                                return@Button
                            }
                            viewModel.chargeWallet(amt) { ok ->
                                if (ok) {
                                    statusMessage = "بروزرسانی کیف پول و ثبت تراکنش با موفقیت انجام شد!"
                                    chargeAmount = ""
                                } else {
                                    statusMessage = "خطا در برقراری تراکنش."
                                }
                            }
                        },
                        colors = ButtonDefaults.buttonColors(containerColor = MangataPrimaryContainer),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text("پرداخت و همگام‌سازی", color = Color.White)
                    }

                    if (statusMessage.isNotEmpty()) {
                        Text(statusMessage, color = MangataPrimary, fontSize = 11.sp)
                    }
                }
            }

            // Force cache clearance & updates (specification block!)
            item {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .background(MangataSurface, RoundedCornerShape(12.dp))
                        .padding(16.dp),
                    horizontalAlignment = Alignment.End,
                    verticalArrangement = Arrangement.spacedBy(10.dp)
                ) {
                    Text("بروزرسانی کش و بازسازی همگام‌سازی", color = MangataPrimary, fontSize = 14.sp, fontWeight = FontWeight.Bold)
                    Text("این دکمه کش‌ها را پاکسازی کرده و با دیتابیس همگام می‌کند بدون اینکه شما را از حساب کاربری خارج کند.", color = MangataSubText, fontSize = 11.sp, textAlign = TextAlign.Right)
                    
                    Button(
                        onClick = {
                            viewModel.triggerClearanceCache()
                            Toast.makeText(context, "کش سیستم پاک شد و داده‌های بهینه لود گردید!", Toast.LENGTH_SHORT).show()
                        },
                        colors = ButtonDefaults.buttonColors(containerColor = MangataSurfaceHigh),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Icon(Icons.Default.Refresh, contentDescription = "Clear Cache", tint = MangataPrimary)
                        Spacer(modifier = Modifier.width(8.dp))
                        Text("پاکسازی کش و بروزرسانی", color = MangataText)
                    }
                }
            }

            // Log Out Button
            item {
                Button(
                    onClick = {
                        viewModel.logout()
                        Toast.makeText(context, "از حساب کاربری خارج شدید", Toast.LENGTH_SHORT).show()
                    },
                    colors = ButtonDefaults.buttonColors(containerColor = Color.Red.copy(alpha = 0.8f)),
                    shape = RoundedCornerShape(8.dp),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Text("خروج از اکانت کاربری", color = Color.White)
                }
            }
        }
    }
}

// -------------------------------------------------------------
// GUARD SCREEN: INTERCEPT SYSTEM WITH FORCED-UPDATE ON ANDROID
// -------------------------------------------------------------
@Composable
fun ForcedUpdateScreen(
    forcedUpdate: ForcedUpdateResponse,
    onCheckAgain: () -> Unit
) {
    val context = LocalContext.current
    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(MangataBackground)
            .padding(24.dp),
        contentAlignment = Alignment.Center
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .background(MangataSurface, RoundedCornerShape(16.dp))
                .border(2.dp, Color.Red.copy(alpha = 0.5f), RoundedCornerShape(16.dp))
                .padding(24.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(16.dp)
        ) {
            Icon(Icons.Default.Warning, contentDescription = "Update urgent", tint = Color.Red, modifier = Modifier.size(64.dp))
            
            Text(
                text = "بروزرسانی اجباری الزامی است!",
                color = Color.White,
                fontSize = 20.sp,
                fontWeight = FontWeight.Bold,
                textAlign = TextAlign.Center
            )

            Text(
                text = forcedUpdate.message,
                color = MangataText,
                fontSize = 13.sp,
                textAlign = TextAlign.Center,
                lineHeight = 18.sp
            )

            Text(
                text = "نسخه الزامی: ${forcedUpdate.version}",
                color = MangataPrimary,
                fontSize = 11.sp,
                fontWeight = FontWeight.Bold,
                fontFamily = FontFamily.Monospace
            )

            Button(
                onClick = {
                    try {
                        val browserIntent = Intent(Intent.ACTION_VIEW, Uri.parse(forcedUpdate.url))
                        context.startActivity(browserIntent)
                    } catch (e: Exception) {
                        Toast.makeText(context, "مشکلی در بازگشایی مرورگر وجود دارد لینک مستقیم: ${forcedUpdate.url}", Toast.LENGTH_LONG).show()
                    }
                },
                colors = ButtonDefaults.buttonColors(containerColor = Color.Red),
                modifier = Modifier.fillMaxWidth()
            ) {
                Icon(Icons.Default.Share, contentDescription = "Download")
                Spacer(modifier = Modifier.width(8.dp))
                Text("دانلود مستقیم فایل APK جدید", color = Color.White, fontWeight = FontWeight.Bold)
            }

            OutlinedButton(
                onClick = onCheckAgain,
                colors = ButtonDefaults.outlinedButtonColors(contentColor = MangataPrimary),
                modifier = Modifier.fillMaxWidth()
            ) {
                Text("بررسی مجدد وضعیت بروزرسانی")
            }
        }
    }
}
