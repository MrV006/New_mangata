package com.example.data.api

import com.example.data.model.*
import retrofit2.http.*

interface MangataApiService {

    @GET("api.php?action=get_forced_update")
    suspend fun getForcedUpdate(): ForcedUpdateResponse

    @POST("api.php?action=login")
    suspend fun login(@Body body: Map<String, String>): AuthResponse

    @POST("api.php?action=register")
    suspend fun register(@Body body: Map<String, String>): AuthResponse

    @GET("api.php?action=get_manhwas")
    suspend fun getManhwas(): Map<String, Any> // Flexible parser for generic lists

    @GET("api.php?action=get_manhwas")
    suspend fun getManhwaDetail(@Query("manhwa_id") manhwaId: Int): ManhwaDetailResponse

    @GET("api.php?action=get_chapter")
    suspend fun getChapterDetail(@Query("chapter_id") chapterId: Int): ChapterDetailResponse

    @POST("api.php?action=sync_progress")
    suspend fun syncProgress(@Body body: Map<String, Int>): GenericResponse

    @POST("api.php?action=submit_ticket")
    suspend fun submitTicket(@Body body: Map<String, String>): GenericResponse

    @GET("api.php?action=get_tickets")
    suspend fun getTickets(@Query("user_id") userId: Int): TicketResponse

    @POST("api.php?action=add_comment")
    suspend fun submitComment(@Body body: Map<String, String>): GenericResponse

    @GET("api.php?action=get_comments")
    suspend fun getComments(@Query("manhwa_id") manhwaId: Int): CommentsResponse

    @POST("api.php?action=toggle_favorite")
    suspend fun toggleFavorite(@Body body: Map<String, Int>): FavResponse

    @POST("api.php?action=add_balance")
    suspend fun chargeWallet(@Body body: Map<String, Float>): AuthResponse
}
