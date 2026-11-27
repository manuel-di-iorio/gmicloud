#pragma once

#include "CoreMinimal.h"
#include "Engine/EngineTypes.h"
#include "Subsystems/GameInstanceSubsystem.h"
#include "GMICloudTypes.h"
#include "GMICloudSubsystem.generated.h"

class FJsonObject;
class UGMICloudConfig;

/**
 * Game instance subsystem exposing GMI Cloud leaderboards and player login to
 * Blueprint and C++.
 */
UCLASS()
class GMICLOUD_API UGMICloudSubsystem : public UGameInstanceSubsystem
{
    GENERATED_BODY()

public:
    virtual void Initialize(FSubsystemCollectionBase& Collection) override;
    virtual void Deinitialize() override;

    UFUNCTION(BlueprintCallable, Category = "GMI Cloud")
    void Configure(UGMICloudConfig* InConfig);

    UFUNCTION(BlueprintCallable, Category = "GMI Cloud")
    void ConfigureWithCredentials(int32 InGameId, const FString& InGameSecret, const FString& InEnvironment);

    UFUNCTION(BlueprintCallable, Category = "GMI Cloud")
    void SetPlayer(const FString& InToken, const FString& InUsername, int64 InUserId);

    UFUNCTION(BlueprintCallable, Category = "GMI Cloud")
    void ClearPlayer();

    UFUNCTION(BlueprintPure, Category = "GMI Cloud")
    bool IsConfigured() const;

    UFUNCTION(BlueprintPure, Category = "GMI Cloud")
    bool IsLoggedIn() const;

    UFUNCTION(BlueprintPure, Category = "GMI Cloud")
    FString GetUsername() const;

    UFUNCTION(BlueprintPure, Category = "GMI Cloud")
    FString GetPendingLoginUrl() const;

    UFUNCTION(BlueprintCallable, Category = "GMI Cloud")
    void SendScore(
        int32 LeaderboardId,
        float Score,
        const FString& PlayerName,
        const FString& Tags,
        const FString& InsertMode,
        FGMICloudResponseDelegate OnComplete);

    UFUNCTION(BlueprintCallable, Category = "GMI Cloud")
    void GetScores(
        int32 LeaderboardId,
        int32 Limit,
        int32 Page,
        const FString& Tags,
        FGMICloudResponseDelegate OnComplete);

    UFUNCTION(BlueprintCallable, Category = "GMI Cloud")
    void Login(FGMICloudResponseDelegate OnComplete);

    UFUNCTION(BlueprintCallable, Category = "GMI Cloud")
    void ValidateToken(FGMICloudResponseDelegate OnComplete);

    UFUNCTION(BlueprintCallable, Category = "GMI Cloud")
    void Logout(FGMICloudResponseDelegate OnComplete);

    UFUNCTION(BlueprintCallable, Category = "GMI Cloud")
    void SendSyncBatch(const TArray<FGMICloudSyncOperation>& Operations, FGMICloudResponseDelegate OnComplete);

private:
    UPROPERTY()
    int32 GameId = 0;

    UPROPERTY()
    FString GameSecret;

    UPROPERTY()
    FString ApiBase;

    UPROPERTY()
    FString AuthBase;

    UPROPERTY()
    FString Token;

    UPROPERTY()
    FString Username;

    UPROPERTY()
    int64 UserId = 0;

    UPROPERTY()
    FString PendingLoginUrl;

    FString PendingSession;
    FGMICloudResponseDelegate PendingLoginDelegate;
    FTimerHandle LoginPollTimer;
    int32 LoginPollCount = 0;
    bool bLoginPollInFlight = false;

    void LoadSavedPlayer();
    void SavePlayer();
    void DeleteSavedPlayer();
    FString SaveSlotName() const;

    void PollLogin();
    void StopLoginPolling();

    void SendRequest(
        const FString& Url,
        const FString& Verb,
        const FString& Body,
        const FString& ContentType,
        FGMICloudResponseDelegate OnComplete);

    FGMICloudResponse BuildResponse(
        int32 StatusCode,
        const FString& Body,
        bool bTransportOk,
        const FString& TransportError) const;

    static bool IsRetryable(const FString& Code, int32 StatusCode);
    static bool ParseJsonObject(const FString& Text, TSharedPtr<FJsonObject>& Out);
};
