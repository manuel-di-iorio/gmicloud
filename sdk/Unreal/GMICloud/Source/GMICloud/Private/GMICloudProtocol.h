#pragma once

#include "CoreMinimal.h"

struct FGMICloudScoreRequest
{
    FString Signed;
    FString Hash;
    FString Body;
    FString ScoreText;
    FString PlayerBase64;
};

/** Pure signing and encoding rules from sdk/PROTOCOL.md. */
class FGMICloudProtocol
{
public:
    static const FString Version;
    static constexpr int32 MaxSyncBatch = 20;

    static FString Base64Player(const FString& PlayerName);
    static FString PercentEncode(const FString& Value);
    static FString FormatScore(double Score);
    static FString Sha1Hex(const FString& Value);

    static FGMICloudScoreRequest BuildScoreRequest(
        const FString& Secret,
        int32 GameId,
        int32 LeaderboardId,
        const FString& Tags,
        double Score,
        const FString& PlayerName);

    static FString BuildListHash(const FString& Secret, int32 GameId, int32 LeaderboardId);
};
