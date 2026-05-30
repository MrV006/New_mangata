package com.example

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.viewModels
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.darkColorScheme
import androidx.compose.ui.Modifier
import com.example.ui.screens.MangataAppContent
import com.example.ui.screens.MangataBackground
import com.example.ui.screens.MangataPrimary
import com.example.ui.screens.MangataSurface
import com.example.ui.viewmodel.MangataViewModel

class MainActivity : ComponentActivity() {
    private val viewModel: MangataViewModel by viewModels()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContent {
            MaterialTheme(
                colorScheme = darkColorScheme(
                    background = MangataBackground,
                    surface = MangataSurface,
                    primary = MangataPrimary
                )
            ) {
                Surface(
                    modifier = Modifier.fillMaxSize(),
                    color = MaterialTheme.colorScheme.background
                ) {
                    MangataAppContent(viewModel = viewModel)
                }
            }
        }
    }
}
