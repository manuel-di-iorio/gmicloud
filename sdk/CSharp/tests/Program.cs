using System.Text.Json.Nodes;
using GmiCloud;

var root = FindRoot();
var fixtures = Path.Combine(root, "sdk", "spec", "fixtures");

var submit = JsonNode.Parse(File.ReadAllText(Path.Combine(fixtures, "submit_public.json")))!.AsObject();
var submitParams = submit["params"]!.AsObject();
var submitRequest = GmiProtocol.BuildScoreRequest(
    submit["secret"]!.GetValue<string>(),
    submitParams["game"]!.GetValue<int>(),
    submitParams["leaderboard_id"]!.GetValue<int>(),
    submitParams["tags"]!.GetValue<string>(),
    submitParams["score"]!.GetValue<int>(),
    submitParams["player"]!.GetValue<string>());

Assert(submitRequest.Signed == submit["canonical"]!.GetValue<string>(), "canonical string");
Assert(submitRequest.Hash == submit["hash"]!.GetValue<string>(), "score hash");
Assert(submitRequest.Body == submit["body"]!.GetValue<string>(), "form body");
Assert(submitRequest.PlayerBase64 == submitParams["player_base64"]!.GetValue<string>(), "player Base64");
Assert(submitRequest.Body.Contains("%2B"), "plus is percent-encoded");

var list = JsonNode.Parse(File.ReadAllText(Path.Combine(fixtures, "list_private.json")))!.AsObject();
var listParams = list["params"]!.AsObject();
var listHash = GmiProtocol.BuildListHash(
    list["secret"]!.GetValue<string>(),
    listParams["game"]!.GetValue<int>(),
    listParams["leaderboard_id"]!.GetValue<int>());
Assert(listHash == list["hash"]!.GetValue<string>(), "list hash");

var sync = JsonNode.Parse(File.ReadAllText(Path.Combine(fixtures, "sync_batch.json")))!.AsObject();
var operations = sync["operations"]!.AsArray();
Assert(operations.Count <= sync["max_operations"]!.GetValue<int>(), "sync batch size");
var seen = new HashSet<string>();
foreach (var node in operations)
{
    var operation = node!.AsObject();
    var payload = operation["payload"]!.AsObject();
    var id = operation["op_id"]!.GetValue<string>();
    Assert(seen.Add(id), "unique op_id");
    var player = System.Text.Encoding.UTF8.GetString(Convert.FromBase64String(payload["player"]!.GetValue<string>()));
    var request = GmiProtocol.BuildScoreRequest(
        sync["secret"]!.GetValue<string>(),
        payload["game"]!.GetValue<int>(),
        payload["leaderboard_id"]?.GetValue<int>(),
        null,
        payload["score"]!.GetValue<int>(),
        player);
    Assert(request.Signed == operation["canonical"]!.GetValue<string>(), "sync canonical string");
    Assert(request.Hash == payload["hash"]!.GetValue<string>(), "sync hash");
    Assert(!payload["player"]!.GetValue<string>().Contains('%'), "sync player is raw Base64");
}

Assert(GmiProtocol.FormatScore(1337.0) == "1337", "integral float formatting");
Assert(GmiProtocol.PercentEncode("fn5+") == "fn5%2B", "plus encoding");
Assert(GmiProtocol.PercentEncode("UGxheWVyIE9uZQ==") == "UGxheWVyIE9uZQ%3D%3D", "padding encoding");

Console.WriteLine("C# protocol checks passed");
return;

static void Assert(bool condition, string label)
{
    if (!condition) throw new InvalidOperationException("check failed: " + label);
}

static string FindRoot()
{
    var directory = new DirectoryInfo(AppContext.BaseDirectory);
    while (directory is not null)
    {
        if (Directory.Exists(Path.Combine(directory.FullName, "sdk", "spec")))
        {
            return directory.FullName;
        }
        directory = directory.Parent;
    }
    throw new DirectoryNotFoundException("sdk/spec/fixtures not found");
}
