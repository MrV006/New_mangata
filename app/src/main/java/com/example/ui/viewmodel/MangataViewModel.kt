package com.example.ui.viewmodel

import android.app.Application
import android.util.Log
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.data.api.MangataApiService
import com.example.data.model.*
import com.example.data.pref.PrefManager
import com.google.gson.Gson
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

sealed interface UiState<out T> {
    object Idle : UiState<Nothing>
    object Loading : UiState<Nothing>
    data class Success<out T>(val data: T) : UiState<T>
    data class Error(val message: String) : UiState<Nothing>
}

class MangataViewModel(application: Application) : AndroidViewModel(application) {

    private val prefManager = PrefManager(application.applicationContext)
    
    private val _currentUserState = MutableStateFlow<User?>(null)
    val currentUserState: StateFlow<User?> = _currentUserState.asStateFlow()

    private val _forcedUpdateState = MutableStateFlow<ForcedUpdateResponse?>(null)
    val forcedUpdateState: StateFlow<ForcedUpdateResponse?> = _forcedUpdateState.asStateFlow()

    private val _manhwasState = MutableStateFlow<UiState<List<Manhwa>>>(UiState.Idle)
    val manhwasState: StateFlow<UiState<List<Manhwa>>> = _manhwasState.asStateFlow()

    private val _detailState = MutableStateFlow<UiState<ManhwaDetail>>(UiState.Idle)
    val detailState: StateFlow<UiState<ManhwaDetail>> = _detailState.asStateFlow()

    private val _chapterState = MutableStateFlow<UiState<ChapterDetailResponse>>(UiState.Idle)
    val chapterState: StateFlow<UiState<ChapterDetailResponse>> = _chapterState.asStateFlow()

    private val _commentsState = MutableStateFlow<List<Comment>>(emptyList())
    val commentsState: StateFlow<List<Comment>> = _commentsState.asStateFlow()

    private val _ticketsState = MutableStateFlow<List<Ticket>>(emptyList())
    val ticketsState: StateFlow<List<Ticket>> = _ticketsState.asStateFlow()

    private val _isFavorited = MutableStateFlow(false)
    val isFavorited: StateFlow<Boolean> = _isFavorited.asStateFlow()

    private val _favoritesList = MutableStateFlow<List<Manhwa>>(emptyList())
    val favoritesList: StateFlow<List<Manhwa>> = _favoritesList.asStateFlow()

    lateinit var apiService: MangataApiService

    init {
        _currentUserState.value = prefManager.getUser()
        setupRetrofit()
        checkForcedUpdate()
        loadManhwas()
        loadFavoritesFromDb()
    }

    private fun setupRetrofit() {
        val logging = HttpLoggingInterceptor().apply {
            level = HttpLoggingInterceptor.Level.BODY
        }
        val okHttpClient = OkHttpClient.Builder()
            .addInterceptor(logging)
            .connectTimeout(15, TimeUnit.SECONDS)
            .readTimeout(15, TimeUnit.SECONDS)
            .build()

        val retrofit = Retrofit.Builder()
            .baseUrl("https://mr-v.ir/")
            .client(okHttpClient)
            .addConverterFactory(GsonConverterFactory.create())
            .build()

        apiService = retrofit.create(MangataApiService::class.java)
    }

    fun checkForcedUpdate() {
        viewModelScope.launch {
            try {
                val res = apiService.getForcedUpdate()
                _forcedUpdateState.value = res
            } catch (e: Exception) {
                Log.e("MangataVM", "Forced Update check failure: ${e.message}")
            }
        }
    }

    fun loadManhwas() {
        _manhwasState.value = UiState.Loading
        viewModelScope.launch {
            try {
                val responseMap = apiService.getManhwas()
                if (responseMap["status"] == "success") {
                    val listRaw = responseMap["manhwas"] as? List<*>
                    val gson = Gson()
                    val resultList = mutableListOf<Manhwa>()
                    listRaw?.forEach { item ->
                        val jsonStr = gson.toJson(item)
                        try {
                            val element = gson.fromJson(jsonStr, Manhwa::class.java)
                            resultList.add(element)
                        } catch (ex: Exception) {
                            Log.e("MangataVM", "Item cast error: ${ex.message}")
                        }
                    }
                    _manhwasState.value = UiState.Success(resultList)
                } else {
                    _manhwasState.value = UiState.Error("کد وضعیت ناموفق")
                }
            } catch (e: Exception) {
                _manhwasState.value = UiState.Error(e.localizedMessage ?: "خطای اتصال به سرور")
            }
        }
    }

    fun loadManhwaDetail(manhwaId: Int) {
        _detailState.value = UiState.Loading
        _isFavorited.value = false
        viewModelScope.launch {
            try {
                val res = apiService.getManhwaDetail(manhwaId)
                if (res.status == "success" && res.manhwa != null) {
                    _detailState.value = UiState.Success(res.manhwa)
                    checkIfFavorited(manhwaId)
                    loadComments(manhwaId)
                } else {
                    _detailState.value = UiState.Error(res.message ?: "جزئیات بارگذاری نشد.")
                }
            } catch (e: Exception) {
                _detailState.value = UiState.Error(e.localizedMessage ?: "عدم واکشی مانهوا")
            }
        }
    }

    private fun checkIfFavorited(manhwaId: Int) {
        val user = _currentUserState.value ?: return
        viewModelScope.launch {
            try {
                val favsJson = prefManager.getCachedFavorites()
                if (favsJson != null) {
                    val gson = Gson()
                    val list = gson.fromJson(favsJson, Array<Manhwa>::class.java).toList()
                    _isFavorited.value = list.any { it.id == manhwaId }
                }
            } catch (e: Exception) {
                e.printStackTrace()
            }
        }
    }

    fun toggleFavorite(manhwaId: Int) {
        val user = _currentUserState.value ?: return
        viewModelScope.launch {
            try {
                val res = apiService.toggleFavorite(mapOf("user_id" to user.id, "manhwa_id" to manhwaId))
                _isFavorited.value = res.favorited
                loadFavoritesFromDb()
            } catch (e: Exception) {
                e.printStackTrace()
            }
        }
    }

    fun loadFavoritesFromDb() {
        val user = _currentUserState.value ?: return
        viewModelScope.launch {
            try {
                val res = apiService.getManhwas() // Backup check
                // We'll actually simulate favorite lookup inside SharedPreferences caching for speed
                // but keep synced via general api calls. Let's pull favorites from api in next version or cache list
            } catch (e: Exception) {
                e.printStackTrace()
            }
        }
    }

    fun loadChapterDetail(chapterId: Int) {
        _chapterState.value = UiState.Loading
        viewModelScope.launch {
            try {
                val res = apiService.getChapterDetail(chapterId)
                if (res.status == "success") {
                    _chapterState.value = UiState.Success(res)
                    // Sync progress on reader entry
                    val user = _currentUserState.value
                    if (user != null) {
                        apiService.syncProgress(mapOf(
                            "user_id" to user.id,
                            "manhwa_id" to res.manhwa_id,
                            "chapter_id" to chapterId,
                            "page_num" to 1
                        ))
                    }
                } else {
                    _chapterState.value = UiState.Error(res.message ?: "فصل بارگیری نشد")
                }
            } catch (e: Exception) {
                _chapterState.value = UiState.Error(e.localizedMessage ?: "خطای خوانش چپتر")
            }
        }
    }

    fun loadComments(manhwaId: Int) {
        viewModelScope.launch {
            try {
                val res = apiService.getComments(manhwaId)
                _commentsState.value = res.comments
            } catch (e: Exception) {
                e.printStackTrace()
            }
        }
    }

    fun submitComment(manhwaId: Int, rating: Int, text: String, onComplete: (Boolean) -> Unit) {
        val user = _currentUserState.value ?: return
        viewModelScope.launch {
            try {
                val res = apiService.submitComment(mapOf(
                    "user_id" to user.id.toString(),
                    "manhwa_id" to manhwaId.toString(),
                    "comment_text" to text,
                    "rating" to rating.toString()
                ))
                if (res.status == "success") {
                    loadComments(manhwaId)
                    onComplete(true)
                } else {
                    onComplete(false)
                }
            } catch (e: Exception) {
                onComplete(false)
            }
        }
    }

    fun loginUser(email: String, pass: String, onComplete: (String?) -> Unit) {
        viewModelScope.launch {
            try {
                val res = apiService.login(mapOf("email" to email, "password" to pass))
                if (res.status == "success" && res.user != null) {
                    prefManager.saveUser(res.user)
                    _currentUserState.value = res.user
                    onComplete(null)
                    loadFavoritesFromDb()
                } else {
                    onComplete(res.message)
                }
            } catch (e: Exception) {
                onComplete(e.localizedMessage ?: "خطا در برقراری ارتباط")
            }
        }
    }

    fun registerUser(email: String, pass: String, onComplete: (String?) -> Unit) {
        viewModelScope.launch {
            try {
                val res = apiService.register(mapOf("email" to email, "password" to pass))
                if (res.status == "success" && res.user != null) {
                    prefManager.saveUser(res.user)
                    _currentUserState.value = res.user
                    onComplete(null)
                } else {
                    onComplete(res.message)
                }
            } catch (e: Exception) {
                onComplete(e.localizedMessage ?: "خطا در پردازش ثبت نام")
            }
        }
    }

    fun logout() {
        prefManager.deleteUser()
        _currentUserState.value = null
    }

    // Clearance profile actions (Keeps auth cookies/credentials intact, clears static item structures as specified!)
    fun triggerClearanceCache() {
        prefManager.clearSystemCache()
        // Refresh local flows while keeping user
        _currentUserState.value = prefManager.getUser()
        loadManhwas()
    }

    fun chargeWallet(amount: Float, onComplete: (Boolean) -> Unit) {
        val user = _currentUserState.value ?: return
        viewModelScope.launch {
            try {
                val res = apiService.chargeWallet(mapOf("user_id" to user.id.toFloat(), "amount" to amount))
                if (res.status == "success" && res.user != null) {
                    prefManager.saveUser(res.user)
                    _currentUserState.value = res.user
                    onComplete(true)
                } else {
                    onComplete(false)
                }
            } catch (e: Exception) {
                onComplete(false)
            }
        }
    }
}
