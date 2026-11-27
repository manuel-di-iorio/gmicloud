#include "GMICloudProtocol.h"

#include "Containers/StringConv.h"
#include "GenericPlatform/GenericPlatformHttp.h"
#include "Misc/Base64.h"
#include "Misc/Sha1.h"

const FString FGMICloudProtocol::Version = TEXT("1.0.0");

FString FGMICloudProtocol::Base64Player(const FString& PlayerName)
{
    return FBase64::Encode(PlayerName);
}

FString FGMICloudProtocol::PercentEncode(const FString& Value)
{
    return FGenericPlatformHttp::UrlEncode(Value);
}

FString FGMICloudProtocol::FormatScore(double Score)
{
    if (FMath::IsNearlyEqual(Score, FMath::TruncToDouble(Score)) && FMath::Abs(Score) < 9007199254740992.0)
    {
        return FString::Printf(TEXT("%lld"), static_cast<int64>(Score));
    }
    return FString::SanitizeFloat(Score);
}

FString FGMICloudProtocol::Sha1Hex(const FString& Value)
{
    FTCHARToUTF8 Utf8(*Value);
    FSHA1 Hash;
    Hash.Update(reinterpret_cast<const uint8*>(Utf8.Get()), Utf8.Length());
    Hash.Final();

    uint8 Digest[20];
    Hash.GetHash(Digest);

    FString Hex;
    Hex.Reserve(40);
    for (int32 Index = 0; Index < 20; ++Index)
    {
        Hex += FString::Printf(TEXT("%02x"), Digest[Index]);
    }
    return Hex;
}

FGMICloudScoreRequest FGMICloudProtocol::BuildScoreRequest(
    const FString& Secret,
    int32 GameId,
    int32 LeaderboardId,
    const FString& Tags,
    double Score,
    const FString& PlayerName)
{
    FGMICloudScoreRequest Result;
    Result.ScoreText = FormatScore(Score);
    Result.PlayerBase64 = Base64Player(PlayerName);

    FString Signed = FString::Printf(TEXT("game=%d"), GameId);
    FString Form = Signed;

    if (LeaderboardId > 0)
    {
        const FString LeaderboardPart = FString::Printf(TEXT("&leaderboard_id=%d"), LeaderboardId);
        Signed += LeaderboardPart;
        Form += LeaderboardPart;
    }

    if (!Tags.IsEmpty())
    {
        Signed += TEXT("&tags=") + Tags;
        Form += TEXT("&tags=") + PercentEncode(Tags);
    }

    const FString ScorePart = TEXT("&score=") + Result.ScoreText + TEXT("&player=");
    Signed += ScorePart + Result.PlayerBase64;
    Form += ScorePart + PercentEncode(Result.PlayerBase64);

    Result.Signed = Signed;
    Result.Hash = Sha1Hex(Signed + Secret);
    Result.Body = Form + TEXT("&hash=") + Result.Hash;
    return Result;
}

FString FGMICloudProtocol::BuildListHash(const FString& Secret, int32 GameId, int32 LeaderboardId)
{
    return Sha1Hex(FString::Printf(TEXT("game=%d&leaderboard_id=%d"), GameId, LeaderboardId) + Secret);
}
