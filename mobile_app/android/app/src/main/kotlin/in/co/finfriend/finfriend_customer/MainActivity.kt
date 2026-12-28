package `in`.co.finfriend.finfriend_customer

import android.Manifest
import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.location.Location
import android.location.LocationListener
import android.location.LocationManager
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel

class MainActivity : FlutterActivity() {
    private val launcherChannel = "devasena/launcher"
    private val notifyChannel = "devasena/notify"
    private val locationChannel = "devasena/location"
    private val defaultChannelId = "devasena_default_v2"
    private val locationReqCode = 4021

    private var pendingLocationResult: MethodChannel.Result? = null
    private val mainHandler = Handler(Looper.getMainLooper())

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        createDevasenaNotificationChannel()
    }

    private fun createDevasenaNotificationChannel() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val name = "Devasena Alerts"
            val descriptionText = "Loan updates, payment receipts, and support replies"
            val importance = NotificationManager.IMPORTANCE_HIGH
            val notifChannel = NotificationChannel(defaultChannelId, name, importance).apply {
                description = descriptionText
                enableVibration(true)
                enableLights(true)
                lockscreenVisibility = Notification.VISIBILITY_PUBLIC
            }
            val manager = getSystemService(NotificationManager::class.java)
            manager?.deleteNotificationChannel("devasena_alerts_v1")
            manager?.createNotificationChannel(notifChannel)
        }
    }

    private fun showTopBarNotification(title: String, body: String) {
        createDevasenaNotificationChannel()
        val manager = getSystemService(NotificationManager::class.java) ?: return

        val launchIntent = Intent(this, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP or Intent.FLAG_ACTIVITY_SINGLE_TOP
        }
        val piFlags = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        } else {
            PendingIntent.FLAG_UPDATE_CURRENT
        }
        val pendingIntent = PendingIntent.getActivity(this, 0, launchIntent, piFlags)

        val builder = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            Notification.Builder(this, defaultChannelId)
        } else {
            @Suppress("DEPRECATION")
            Notification.Builder(this)
                .setPriority(Notification.PRIORITY_HIGH)
                .setDefaults(Notification.DEFAULT_ALL)
        }

        val notification = builder
            .setSmallIcon(R.mipmap.ic_launcher)
            .setContentTitle(title)
            .setContentText(body)
            .setStyle(Notification.BigTextStyle().bigText(body))
            .setColor(0xFFFD1717.toInt())
            .setAutoCancel(true)
            .setContentIntent(pendingIntent)
            .build()

        val notifId = (System.currentTimeMillis() and 0x7FFFFFFF).toInt()
        manager.notify(notifId, notification)
    }

    private fun finishPendingLocation(map: Map<String, Double>?) {
        val cb = pendingLocationResult ?: return
        pendingLocationResult = null
        mainHandler.post { cb.success(map) }
    }

    private fun fetchFreshLocation() {
        try {
            val lm = getSystemService(Context.LOCATION_SERVICE) as LocationManager
            val providers = lm.getProviders(true)
            var best: Location? = null
            for (provider in providers) {
                val loc = lm.getLastKnownLocation(provider) ?: continue
                if (best == null || loc.accuracy < best.accuracy) {
                    best = loc
                }
            }
            // If we have a reasonably recent cached fix (within 5 minutes), return it immediately
            if (best != null && (System.currentTimeMillis() - best.time) < 5 * 60 * 1000L) {
                finishPendingLocation(mapOf("lat" to best.latitude, "lng" to best.longitude))
                return
            }

            // Otherwise request one fresh GPS / network fix with a 6-second timeout
            val targetProvider = when {
                providers.contains(LocationManager.NETWORK_PROVIDER) -> LocationManager.NETWORK_PROVIDER
                providers.contains(LocationManager.GPS_PROVIDER) -> LocationManager.GPS_PROVIDER
                providers.isNotEmpty() -> providers.first()
                else -> null
            }
            if (targetProvider == null) {
                finishPendingLocation(best?.let { mapOf("lat" to it.latitude, "lng" to it.longitude) })
                return
            }

            var resolved = false
            val listener = object : LocationListener {
                override fun onLocationChanged(location: Location) {
                    if (resolved) return
                    resolved = true
                    try { lm.removeUpdates(this) } catch (_: Exception) {}
                    finishPendingLocation(mapOf("lat" to location.latitude, "lng" to location.longitude))
                }
                @Deprecated("Deprecated in Java")
                override fun onStatusChanged(provider: String?, status: Int, extras: Bundle?) {}
                override fun onProviderEnabled(provider: String) {}
                override fun onProviderDisabled(provider: String) {}
            }

            lm.requestLocationUpdates(targetProvider, 0L, 0f, listener, Looper.getMainLooper())
            mainHandler.postDelayed({
                if (resolved) return@postDelayed
                resolved = true
                try { lm.removeUpdates(listener) } catch (_: Exception) {}
                finishPendingLocation(best?.let { mapOf("lat" to it.latitude, "lng" to it.longitude) })
            }, 6000L)
        } catch (_: Exception) {
            finishPendingLocation(null)
        }
    }

    override fun onRequestPermissionsResult(requestCode: Int, permissions: Array<out String>, grantResults: IntArray) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults)
        if (requestCode == locationReqCode) {
            val granted = grantResults.any { it == PackageManager.PERMISSION_GRANTED }
            if (granted) {
                fetchFreshLocation()
            } else {
                finishPendingLocation(null)
            }
        }
    }

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, launcherChannel).setMethodCallHandler { call, result ->
            if (call.method == "openUrl") {
                val url = call.argument<String>("url") ?: ""
                try {
                    val intent = Intent(Intent.ACTION_VIEW, Uri.parse(url))
                    intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                    startActivity(intent)
                    result.success(true)
                } catch (e: Exception) {
                    result.error("LAUNCH_FAILED", e.message, null)
                }
            } else {
                result.notImplemented()
            }
        }
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, notifyChannel).setMethodCallHandler { call, result ->
            if (call.method == "show") {
                val title = call.argument<String>("title") ?: "Devasena"
                val body = call.argument<String>("body") ?: ""
                try {
                    showTopBarNotification(title, body)
                    result.success(true)
                } catch (e: Exception) {
                    result.error("NOTIFY_FAILED", e.message, null)
                }
            } else {
                result.notImplemented()
            }
        }
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, locationChannel).setMethodCallHandler { call, result ->
            if (call.method == "getLocation") {
                if (pendingLocationResult != null) {
                    result.success(null)
                    return@setMethodCallHandler
                }
                pendingLocationResult = result
                val hasFine = Build.VERSION.SDK_INT < Build.VERSION_CODES.M ||
                    checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED
                val hasCoarse = Build.VERSION.SDK_INT < Build.VERSION_CODES.M ||
                    checkSelfPermission(Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED
                if (!hasFine && !hasCoarse) {
                    if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
                        requestPermissions(
                            arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION),
                            locationReqCode
                        )
                    } else {
                        fetchFreshLocation()
                    }
                } else {
                    fetchFreshLocation()
                }
            } else {
                result.notImplemented()
            }
        }
    }
}
