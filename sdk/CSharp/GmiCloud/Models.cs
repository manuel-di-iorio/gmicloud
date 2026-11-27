using System.Text.Json.Nodes;
using System.Text.Json.Serialization;

namespace GmiCloud;

public sealed class GmiError
{
    public string Code { get; init; } = "NetworkError";
    public string Message { get; init; } = "Request failed.";
    public int Status { get; init; }
    public bool Retryable { get; init; }
}

public sealed class GmiResponse
{
    public bool Ok { get; init; }
    public int Status { get; init; }
    public JsonObject Data { get; init; } = new();
    public GmiError? Error { get; init; }
}

public sealed class GmiSyncOperation
{
    [JsonPropertyName("op_id")]
    public string OpId { get; set; } = Guid.NewGuid().ToString("N");

    [JsonPropertyName("type")]
    public string Type { get; set; } = "score.submit";

    [JsonPropertyName("payload")]
    public JsonObject Payload { get; set; } = new();
}
