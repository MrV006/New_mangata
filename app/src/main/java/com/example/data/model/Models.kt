package com.example.data.model

import kotlinx.serialization.Serializable

@Serializable
data class ForcedUpdateResponse(
    val status: String,
    val active: Int,
    val version: String,
    val message: String,
    val url: String
)

@Serializable
data class AuthResponse(
    val status: String,
    val message: String,
    val user: User? = null
)

@Serializable
data class User(
    val id: Int,
    val email: String,
    val vip_expires: String? = null,
    val balance: Float
)

@Serializable
data class Manhwa(
    val id: Int,
    val title: String,
    val author: String? = null,
    val genre: String,
    val status_text: String,
    val cover_url: String,
    val is_featured: Int = 0,
    val views: Int = 0
)

@Serializable
data class ManhwaDetail(
    val id: Int,
    val title: String,
    val author: String? = null,
    val genre: String,
    val status_text: String,
    val cover_url: String,
    val summary: String? = null,
    val views: Int,
    val chapters: List<Chapter> = emptyList()
)

@Serializable
data class ManhwaDetailResponse(
    val status: String,
    val manhwa: ManhwaDetail? = null,
    val message: String? = null
)

@Serializable
data class Chapter(
    val id: Int,
    val chapter_number: Float,
    val title: String,
    val is_vip: Int = 0
)

@Serializable
data class ChapterDetailResponse(
    val status: String,
    val chapter_id: Int,
    val manhwa_id: Int,
    val chapter_number: Float,
    val title: String,
    val is_vip: Int,
    val pages: List<String> = emptyList(),
    val message: String? = null
)

@Serializable
data class Ticket(
    val id: Int,
    val subject: String,
    val status: String,
    val ticket_code: String,
    val created_at: String,
    val messages: List<TicketMessage> = emptyList()
)

@Serializable
data class TicketResponse(
    val status: String,
    val tickets: List<Ticket> = emptyList(),
    val message: String? = null
)

@Serializable
data class TicketMessage(
    val sender_role: String,
    val message: String,
    val created_at: String
)

@Serializable
data class GenericResponse(
    val status: String,
    val message: String
)

@Serializable
data class FavResponse(
    val status: String,
    val favorited: Boolean = false,
    val message: String
)

@Serializable
data class Comment(
    val email: String,
    val comment_text: String,
    val rating: Int,
    val created_at: String
)

@Serializable
data class CommentsResponse(
    val status: String,
    val comments: List<Comment> = emptyList(),
    val message: String? = null
)
