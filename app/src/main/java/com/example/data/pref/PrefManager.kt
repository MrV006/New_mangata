package com.example.data.pref

import android.content.Context
import android.content.SharedPreferences
import com.example.data.model.User
import kotlinx.serialization.json.Json
import kotlinx.serialization.encodeToString

class PrefManager(context: Context) {
    private val prefs: SharedPreferences = context.getSharedPreferences("mangata_prefs", Context.MODE_PRIVATE)
    private val json = Json { ignoreUnknownKeys = true }

    fun saveUser(user: User) {
        try {
            val str = json.encodeToString(user)
            prefs.edit().putString("auth_user", str).apply()
        } catch (e: Exception) {
            e.printStackTrace()
        }
    }

    fun getUser(): User? {
        val str = prefs.getString("auth_user", null) ?: return null
        return try {
            json.decodeFromString<User>(str)
        } catch (e: Exception) {
            null
        }
    }

    fun deleteUser() {
        prefs.edit().remove("auth_user").apply()
        prefs.edit().remove("favorite_list_cache").apply()
    }

    // Cache management (Must NOT eject the user session, but clears everything else)
    fun clearSystemCache() {
        val userItem = prefs.getString("auth_user", null)
        prefs.edit().clear().apply()
        
        // Re-inject the user identity safely
        if (userItem != null) {
            prefs.edit().putString("auth_user", userItem).apply()
        }
    }

    fun cacheFavorites(listJson: String) {
        prefs.edit().putString("favorite_list_cache", listJson).apply()
    }

    fun getCachedFavorites(): String? {
        return prefs.getString("favorite_list_cache", null)
    }
}
