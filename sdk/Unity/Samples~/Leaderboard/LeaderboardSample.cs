using GmiCloud;
using UnityEngine;

/// <summary>
/// Minimal sample: add this script and a GmiCloudClient component to a GameObject,
/// assign the config asset, then press Play.
/// </summary>
public sealed class LeaderboardSample : MonoBehaviour
{
    public GmiCloudClient Client;
    public int LeaderboardId = 30;

    private string _status = "Ready";
    private string _output = "";

    private void Start()
    {
        if (Client == null)
        {
            Client = GetComponent<GmiCloudClient>();
        }
    }

    private void OnGUI()
    {
        GUILayout.BeginArea(new Rect(20, 20, 520, 520));
        GUILayout.Label("GMI Cloud - Unity sample");
        GUILayout.Label("Player: " + (Client != null && Client.IsLoggedIn ? Client.Username : "guest"));

        GUILayout.BeginHorizontal();
        if (GUILayout.Button("Send score"))
        {
            Client.SendScore(new GmiScoreOptions
            {
                LeaderboardId = LeaderboardId,
                Player = "Harry",
                Score = Random.Range(100, 5000)
            }, ShowResponse);
        }
        if (GUILayout.Button("Leaderboard"))
        {
            Client.GetScores(new GmiListOptions { LeaderboardId = LeaderboardId, Limit = 10 }, response =>
            {
                if (!response.Ok)
                {
                    ShowResponse(response);
                    return;
                }
                var lines = "";
                if (response.Data.ContainsKey("scores") && response.Data["scores"] is System.Collections.IEnumerable scores)
                {
                    foreach (var row in scores)
                    {
                        if (row is System.Collections.Generic.Dictionary<string, object> entry)
                        {
                            lines += entry["username"] + ": " + entry["score"] + "\n";
                        }
                    }
                }
                _output = lines;
                _status = "Leaderboard loaded";
            });
        }
        if (GUILayout.Button("Login"))
        {
            Client.Login(response =>
            {
                _status = response.Ok ? "Logged in as " + Client.Username : "Login failed: " + response.Error.Message;
            });
        }
        if (GUILayout.Button("Logout"))
        {
            Client.Logout(response => _status = "Logged out");
        }
        GUILayout.EndHorizontal();

        GUILayout.Space(8);
        GUILayout.Label(_status);
        GUILayout.Label(_output);
        GUILayout.EndArea();
    }

    private void ShowResponse(GmiResponse response)
    {
        _status = response.Ok
            ? "Position: " + (response.Data.ContainsKey("position") ? response.Data["position"].ToString() : "?")
            : "Error: " + response.Error.Code + " - " + response.Error.Message;
    }
}
