using UnityEngine;

namespace GmiCloud
{
    [CreateAssetMenu(menuName = "GMI Cloud/Config", fileName = "GmiCloudConfig")]
    public sealed class GmiCloudConfig : ScriptableObject
    {
        [Tooltip("Numeric game id from the GMI Cloud dashboard.")]
        public int GameId;

        [Tooltip("Game client secret. Keep the asset out of public repositories.")]
        public string GameSecret;

        [Tooltip("Use production, or localhost while developing against a local server.")]
        public string Environment = "production";
    }
}
