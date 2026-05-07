import okhttp3.Call;
import okhttp3.Callback;
import okhttp3.MediaType;
import okhttp3.OkHttpClient;
import okhttp3.Request;
import okhttp3.RequestBody;
import okhttp3.Response;
import java.io.IOException;

public class MobileAppIntegration {

    /**
     * Call this function when your Android App receives an SMS.
     * Ensure you have added the OkHttp dependency in your build.gradle:
     * implementation("com.squareup.okhttp3:okhttp:4.10.0")
     * 
     * IMPORTANT: Replace YOUR_SERVER_IP with the actual local IP address 
     * of your XAMPP server (e.g., "192.168.1.5"). Do not use "localhost" 
     * here because from the Android emulator, "localhost" points to the emulator itself.
     */
    private void sendToServer(String message) {

        OkHttpClient client = new OkHttpClient();

        // Make sure to escape quotes in the message
        String escapedMessage = message.replace("\"", "\\\"");
        String json = "{ \"message\": \"" + escapedMessage + "\" }";

        RequestBody body = RequestBody.create(
                json,
                MediaType.get("application/json")
        );

        // Update this URL to point to your XAMPP server
        String apiUrl = "http://YOUR_SERVER_IP/cyber security/backend/api/sms.php";

        Request request = new Request.Builder()
                .url(apiUrl)
                .post(body)
                .build();

        client.newCall(request).enqueue(new Callback() {
            @Override
            public void onFailure(Call call, IOException e) {
                e.printStackTrace();
            }

            @Override
            public void onResponse(Call call, Response response) throws IOException {
                if(response.isSuccessful()) {
                    System.out.println("SMS Alert sent to SOC Dashboard successfully!");
                }
            }
        });
    }
}
