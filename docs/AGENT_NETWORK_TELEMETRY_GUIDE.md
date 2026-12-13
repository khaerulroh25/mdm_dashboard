# Panduan Integrasi Telemetri Jaringan & Wi-Fi (KitaPantau Location Agent)

Backend Laravel (`POST /api/telemetry/location` di `App\Http\Controllers\TelemetryController`) kini mendukung pelaporan status **Wi-Fi**, **Data Seluler**, **ketersediaan koneksi internet**, serta **buffer log kejadian offline**.

Semua field baru bersifat **opsional** (*backward-compatible*), sehingga perangkat dengan APK versi lama tetap berfungsi normal tanpa error.

---

## 1. Payload JSON Baru (`POST /api/telemetry/location`)

Tambahkan field berikut ke body JSON yang dikirim oleh aplikasi `com.amanin.mdm.locationagent`:

```json
{
  "token": "<AGENT_TOKEN>",
  "latitude": -6.5325917,
  "longitude": 107.67218,
  "accuracy": 18.5,
  "android_id": "5a3ee955da534c78",
  "hardware_model": "Infinix X6840",
  "brand": "Infinix",
  "battery_level": 82,
  "phone_numbers": ["+6288905240380"],

  "internet_available": true,
  "active_network_type": "WIFI",
  "wifi_enabled": true,
  "wifi_connected": true,
  "wifi_ssid": "Rumah_WiFi",
  "wifi_rssi": -58,
  "mobile_data_enabled": true,
  "cellular_network_type": "4G LTE",
  "cellular_signal_level": 4,
  "airplane_mode": false,

  "offline_events": [
    {
      "event_type": "MOBILE_DATA_DISABLED",
      "occurred_at": "2026-12-09T07:10:00+07:00",
      "details": "Toggle data seluler dimatikan oleh pengguna"
    },
    {
      "event_type": "INTERNET_LOST",
      "occurred_at": "2026-12-09T07:10:02+07:00",
      "details": "Koneksi internet terputus"
    }
  ]
}
```

### Respon Server
Jika sukses, server akan mengembalikan:
```json
{
  "success": true,
  "matched": true,
  "network_status_recorded": true,
  "offline_events_processed": 2
}
```
Jika `success == true`, agent dapat mengosongkan antrean `offline_events` lokal di perangkat.

---

## 2. Izin (`AndroidManifest.xml`)

Pastikan izin berikut ada di `AndroidManifest.xml` aplikasi agent:

```xml
<uses-permission android:name="android.permission.ACCESS_NETWORK_STATE" />
<uses-permission android:name="android.permission.ACCESS_WIFI_STATE" />
<uses-permission android:name="android.permission.ACCESS_FINE_LOCATION" />
<uses-permission android:name="android.permission.READ_PHONE_STATE" />
```

---

## 3. Helper Kotlin: Mengambil Status Wi-Fi, Data Seluler & Internet

```kotlin
package com.amanin.mdm.locationagent

import android.annotation.SuppressLint
import android.content.Context
import android.net.ConnectivityManager
import android.net.NetworkCapabilities
import android.net.wifi.WifiManager
import android.os.Build
import android.provider.Settings
import android.telephony.TelephonyManager
import org.json.JSONObject

object NetworkTelemetryHelper {

    @SuppressLint("MissingPermission")
    fun collect(context: Context): JSONObject {
        val cm = context.getSystemService(Context.CONNECTIVITY_SERVICE) as ConnectivityManager
        val wm = context.applicationContext.getSystemService(Context.WIFI_SERVICE) as WifiManager
        val tm = context.getSystemService(Context.TELEPHONY_SERVICE) as TelephonyManager

        val activeNetwork = cm.activeNetwork
        val caps = cm.getNetworkCapabilities(activeNetwork)

        val internetAvailable = caps != null &&
            caps.hasCapability(NetworkCapabilities.NET_CAPABILITY_INTERNET) &&
            caps.hasCapability(NetworkCapabilities.NET_CAPABILITY_VALIDATED)

        val activeNetworkType = when {
            caps == null -> "NONE"
            caps.hasTransport(NetworkCapabilities.TRANSPORT_WIFI) -> "WIFI"
            caps.hasTransport(NetworkCapabilities.TRANSPORT_CELLULAR) -> "CELLULAR"
            caps.hasTransport(NetworkCapabilities.TRANSPORT_VPN) -> "VPN"
            caps.hasTransport(NetworkCapabilities.TRANSPORT_ETHERNET) -> "ETHERNET"
            else -> "UNKNOWN"
        }

        val wifiEnabled = wm.isWifiEnabled
        val wifiConnected = caps?.hasTransport(NetworkCapabilities.TRANSPORT_WIFI) == true
        var wifiSsid: String? = null
        var wifiRssi: Int? = null
        if (wifiConnected) {
            try {
                @Suppress("DEPRECATION")
                val info = wm.connectionInfo
                if (info != null) {
                    val raw = info.ssid?.trim('"')
                    if (!raw.isNullOrBlank() && !raw.equals("<unknown ssid>", ignoreCase = true)) {
                        wifiSsid = raw
                    }
                    if (info.rssi in -127..0) {
                        wifiRssi = info.rssi
                    }
                }
            } catch (_: Exception) {}
        }

        val mobileDataEnabled: Boolean? = try {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                tm.isDataEnabled
            } else {
                Settings.Global.getInt(context.contentResolver, "mobile_data", 0) == 1
            }
        } catch (_: Exception) {
            null
        }

        val cellularNetworkType: String? = try {
            val type = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.N) {
                tm.dataNetworkType
            } else {
                @Suppress("DEPRECATION")
                tm.networkType
            }
            when (type) {
                TelephonyManager.NETWORK_TYPE_NR -> "5G"
                TelephonyManager.NETWORK_TYPE_LTE -> "4G LTE"
                TelephonyManager.NETWORK_TYPE_HSPAP,
                TelephonyManager.NETWORK_TYPE_HSPA,
                TelephonyManager.NETWORK_TYPE_UMTS -> "3G"
                TelephonyManager.NETWORK_TYPE_EDGE,
                TelephonyManager.NETWORK_TYPE_GPRS -> "2G"
                TelephonyManager.NETWORK_TYPE_UNKNOWN -> "NO_SERVICE"
                else -> "CELLULAR"
            }
        } catch (_: Exception) {
            null
        }

        val cellularSignalLevel: Int? = try {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
                tm.signalStrength?.level // 0..4
            } else null
        } catch (_: Exception) {
            null
        }

        val airplaneMode = Settings.Global.getInt(
            context.contentResolver,
            Settings.Global.AIRPLANE_MODE_ON,
            0
        ) == 1

        return JSONObject().apply {
            put("internet_available", internetAvailable)
            put("active_network_type", activeNetworkType)
            put("wifi_enabled", wifiEnabled)
            put("wifi_connected", wifiConnected)
            if (wifiSsid != null) put("wifi_ssid", wifiSsid)
            if (wifiRssi != null) put("wifi_rssi", wifiRssi)
            if (mobileDataEnabled != null) put("mobile_data_enabled", mobileDataEnabled)
            if (cellularNetworkType != null) put("cellular_network_type", cellularNetworkType)
            if (cellularSignalLevel != null) put("cellular_signal_level", cellularSignalLevel)
            put("airplane_mode", airplaneMode)
        }
    }
}
```

---

## 4. Helper Kotlin: Buffer Log Offline (`OfflineEventBuffer`)

Gunakan `SharedPreferences` + `ConnectivityManager.registerDefaultNetworkCallback(...)` dan `BroadcastReceiver` (`ACTION_SHUTDOWN`, `WIFI_STATE_CHANGED_ACTION`, `AIRPLANE_MODE_CHANGED`) untuk menyimpan kejadian saat perangkat tidak punya internet, lalu kirim pada `offline_events` saat perangkat kembali online:

```kotlin
package com.amanin.mdm.locationagent

import android.content.Context
import org.json.JSONArray
import org.json.JSONObject
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import java.util.TimeZone

object OfflineEventBuffer {
    private const val PREFS = "amanin_offline_events"
    private const val KEY = "events_json"
    private const val MAX_EVENTS = 50

    fun record(context: Context, eventType: String, details: String? = null) {
        val prefs = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE)
        val arr = JSONArray(prefs.getString(KEY, "[]"))

        val isoFormat = SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ssXXX", Locale.US).apply {
            timeZone = TimeZone.getTimeZone("Asia/Jakarta")
        }

        val item = JSONObject().apply {
            put("event_type", eventType)
            put("occurred_at", isoFormat.format(Date()))
            if (!details.isNullOrBlank()) put("details", details)
        }
        arr.put(item)

        // Keep only the latest MAX_EVENTS entries
        val trimmed = JSONArray()
        val start = maxOf(0, arr.length() - MAX_EVENTS)
        for (i in start until arr.length()) {
            trimmed.put(arr.get(i))
        }
        prefs.edit().putString(KEY, trimmed.toString()).apply()
    }

    fun getAll(context: Context): JSONArray {
        val prefs = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE)
        return JSONArray(prefs.getString(KEY, "[]"))
    }

    fun clear(context: Context) {
        context.getSharedPreferences(PREFS, Context.MODE_PRIVATE)
            .edit().putString(KEY, "[]").apply()
    }
}
```

Daftar `event_type` yang dikenali otomatis oleh backend Laravel:
- `INTERNET_LOST`, `INTERNET_RESTORED`
- `WIFI_ENABLED`, `WIFI_DISABLED`
- `MOBILE_DATA_DISABLED`, `MOBILE_DATA_ENABLED`
- `AIRPLANE_MODE_ON`
- `SIM_REMOVED`
- `SHUTDOWN`, `BOOT_COMPLETED`
