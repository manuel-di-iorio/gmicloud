#include "GMICloudSubsystem.h"

#include "Dom/JsonObject.h"
#include "Engine/GameInstance.h"
#include "Engine/World.h"
#include "Dom/JsonValue.h"
#include "GMICloudConfig.h"
#include "GMICloudProtocol.h"
#include "GMICloudSaveGame.h"
#include "GenericPlatform/GenericPlatformHttp.h"
#include "HAL/PlatformProcess.h"
#include "HttpModule.h"
#include "Interfaces/IHttpRequest.h"
#include "Interfaces/IHttpResponse.h"
#include "Kismet/GameplayStatics.h"
#include "Serialization/JsonReader.h"
#include "Serialization/JsonSerializer.h"
#include "Serialization/JsonWriter.h"
#include "TimerManager.h"

namespace
{
    FGMICloudResponse MakeError(const FString& Code, const FString& Message, int32 StatusCode = 0, bool bRetryable = false)
    {
        FGMICloudResponse Result;
        Result.bSuccess = false;
        Result.StatusCode = StatusCode;
        Result.ErrorCode = Code;
        Result.ErrorMessage = Message;
        Result.bRetryable = bRetryable;
        return Result;
    }

    TSharedRef<IHttpRequest, ESPMode::ThreadSafe> MakeRequest(
        const FString& Url,
        const FString& Verb,
        const FString& Body,
        const FString& ContentType)
    {
        TSharedRef<IHttpRequest, ESPMode::ThreadSafe> Request = FHttpModule::Get().CreateRequest();
        Request->SetURL(Url);
        Request->SetVerb(Verb);
        Request->SetHeader(TEXT("Accept"), TEXT("application/json"));
        if (!ContentType.IsEmpty())
        {
            Request->SetHeader(TEXT("Content-Type"), ContentType);
        }
        if (!Body.IsEmpty())
        {
            Request->SetContentAsString(Body);
        }
        return Request;
    }

    FString ResponseText(const FHttpResponsePtr& Response)
    {
        return Response.IsValid() ? Response->GetContentAsString() : FString();
    }
}

void UGMICloudSubsystem::Initialize(FSubsystemCollectionBase& Collection)
{
    Super::Initialize(Collection);
}

void UGMICloudSubsystem::Deinitialize()
{
    StopLoginPolling();
    PendingLoginDelegate = FGMICloudResponseDelegate();
    Super::Deinitialize();
}

void UGMICloudSubsystem::Configure(UGMICloudConfig* InConfig)
{
    if (InConfig == nullptr)
    {
        return;
    }
    ConfigureWithCredentials(InConfig->GameId, InConfig->GameSecret, InConfig->Environment);
}

void UGMICloudSubsystem::ConfigureWithCredentials(int32 InGameId, const FString& InGameSecret, const FString& InEnvironment)
{
    GameId = InGameId;
    GameSecret = InGameSecret;

    const bool bLocal = InEnvironment.Equals(TEXT("localhost"), ESearchCase::IgnoreCase);
    const FString Host = bLocal ? TEXT("http://localhost:8080") : TEXT("https://gmicloud.altervista.org");
    ApiBase = Host + TEXT("/api/v1");
    AuthBase = Host + TEXT("/player-auth");

    LoadSavedPlayer();
}

void UGMICloudSubsystem::SetPlayer(const FString& InToken, const FString& InUsername, int64 InUserId)
{
    Token = InToken;
    Username = InUsername;
    UserId = InUserId;
    if (Token.IsEmpty())
    {
        DeleteSavedPlayer();
    }
    else
    {
        SavePlayer();
    }
}

void UGMICloudSubsystem::ClearPlayer()
{
    Token.Empty();
    Username.Empty();
    UserId = 0;
    DeleteSavedPlayer();
}

bool UGMICloudSubsystem::IsConfigured() const
{
    return GameId > 0 && !GameSecret.IsEmpty();
}

bool UGMICloudSubsystem::IsLoggedIn() const
{
    return !Token.IsEmpty();
}

FString UGMICloudSubsystem::GetUsername() const
{
    return Username;
}

FString UGMICloudSubsystem::GetPendingLoginUrl() const
{
    return PendingLoginUrl;
}

FString UGMICloudSubsystem::SaveSlotName() const
{
    return FString::Printf(TEXT("GMICloud_%d"), GameId);
}

void UGMICloudSubsystem::LoadSavedPlayer()
{
    Token.Empty();
    Username.Empty();
    UserId = 0;

    if (GameId <= 0)
    {
        return;
    }

    if (USaveGame* Loaded = UGameplayStatics::LoadGameFromSlot(SaveSlotName(), 0))
    {
        if (UGMICloudSaveGame* Save = Cast<UGMICloudSaveGame>(Loaded))
        {
            Token = Save->Token;
            Username = Save->Username;
            UserId = Save->UserId;
        }
    }
}

void UGMICloudSubsystem::SavePlayer()
{
    if (GameId <= 0 || Token.IsEmpty())
    {
        return;
    }

    UGMICloudSaveGame* Save = Cast<UGMICloudSaveGame>(
        UGameplayStatics::CreateSaveGameObject(UGMICloudSaveGame::StaticClass()));
    if (Save == nullptr)
    {
        return;
    }

    Save->Token = Token;
    Save->Username = Username;
    Save->UserId = UserId;
    UGameplayStatics::SaveGameToSlot(Save, SaveSlotName(), 0);
}

void UGMICloudSubsystem::DeleteSavedPlayer()
{
    if (GameId > 0)
    {
        UGameplayStatics::DeleteGameInSlot(SaveSlotName(), 0);
    }
}

void UGMICloudSubsystem::SendScore(
    int32 LeaderboardId,
    float Score,
    const FString& PlayerName,
    const FString& Tags,
    const FString& InsertMode,
    FGMICloudResponseDelegate OnComplete)
{
    if (!IsConfigured())
    {
        OnComplete.ExecuteIfBound(MakeError(TEXT("NotInitialized"), TEXT("Call Configure() first.")));
        return;
    }

    const FString EffectivePlayer = IsLoggedIn() ? Username : PlayerName;
    if (EffectivePlayer.IsEmpty())
    {
        OnComplete.ExecuteIfBound(MakeError(TEXT("ValidationError"), TEXT("A player name is required for guest scores.")));
        return;
    }

    const FGMICloudScoreRequest Request = FGMICloudProtocol::BuildScoreRequest(
        GameSecret, GameId, LeaderboardId, Tags, static_cast<double>(Score), EffectivePlayer);

    FString Body = Request.Body;
    if (!InsertMode.IsEmpty())
    {
        Body += TEXT("&insertMode=") + FGMICloudProtocol::PercentEncode(InsertMode);
    }
    if (IsLoggedIn())
    {
        Body += TEXT("&token=") + FGMICloudProtocol::PercentEncode(Token);
    }

    SendRequest(ApiBase + TEXT("/scores/add.php"), TEXT("POST"), Body, TEXT("application/x-www-form-urlencoded"), OnComplete);
}

void UGMICloudSubsystem::GetScores(
    int32 LeaderboardId,
    int32 Limit,
    int32 Page,
    const FString& Tags,
    FGMICloudResponseDelegate OnComplete)
{
    if (!IsConfigured())
    {
        OnComplete.ExecuteIfBound(MakeError(TEXT("NotInitialized"), TEXT("Call Configure() first.")));
        return;
    }

    FString Query = FString::Printf(TEXT("game=%d&leaderboard_id=%d"), GameId, LeaderboardId);
    if (Limit > 0)
    {
        Query += FString::Printf(TEXT("&limit=%d"), Limit);
    }
    if (Page >= 0)
    {
        Query += FString::Printf(TEXT("&page=%d"), Page);
    }
    if (!Tags.IsEmpty())
    {
        Query += TEXT("&tags=") + FGMICloudProtocol::PercentEncode(Tags);
    }
    if (IsLoggedIn())
    {
        Query += TEXT("&token=") + FGMICloudProtocol::PercentEncode(Token);
    }
    Query += TEXT("&hash=") + FGMICloudProtocol::BuildListHash(GameSecret, GameId, LeaderboardId);

    SendRequest(ApiBase + TEXT("/scores/list.php?") + Query, TEXT("GET"), FString(), FString(), OnComplete);
}

void UGMICloudSubsystem::Login(FGMICloudResponseDelegate OnComplete)
{
    if (!IsConfigured())
    {
        OnComplete.ExecuteIfBound(MakeError(TEXT("NotInitialized"), TEXT("Call Configure() first.")));
        return;
    }
    if (IsLoggedIn())
    {
        FGMICloudResponse Result;
        Result.bSuccess = true;
        Result.StatusCode = 200;
        Result.Body = TEXT("{}");
        OnComplete.ExecuteIfBound(Result);
        return;
    }

    const FString Url = AuthBase + TEXT("/login-start.php");
    TSharedRef<IHttpRequest, ESPMode::ThreadSafe> Request = MakeRequest(Url, TEXT("POST"), FString(), TEXT("application/x-www-form-urlencoded"));
    TWeakObjectPtr<UGMICloudSubsystem> WeakThis(this);

    Request->OnProcessRequestComplete().BindLambda([WeakThis, OnComplete](FHttpRequestPtr, FHttpResponsePtr Response, bool bConnected)
    {
        if (!WeakThis.IsValid())
        {
            return;
        }
        UGMICloudSubsystem* Self = WeakThis.Get();
        const int32 Status = Response.IsValid() ? Response->GetResponseCode() : 0;
        const FGMICloudResponse Result = Self->BuildResponse(
            Status,
            ResponseText(Response),
            bConnected && Response.IsValid(),
            Response.IsValid() ? FString() : TEXT("Network error"));

        if (!Result.bSuccess)
        {
            OnComplete.ExecuteIfBound(Result);
            return;
        }

        TSharedPtr<FJsonObject> Json;
        if (!ParseJsonObject(Result.Body, Json))
        {
            OnComplete.ExecuteIfBound(MakeError(TEXT("InvalidResponse"), TEXT("Missing login response.")));
            return;
        }

        FString SessionToken;
        Json->TryGetStringField(TEXT("session_token"), SessionToken);
        if (SessionToken.IsEmpty())
        {
            OnComplete.ExecuteIfBound(MakeError(TEXT("LoginError"), TEXT("The server did not return a session token.")));
            return;
        }

        Self->PendingSession = SessionToken;
        Self->PendingLoginDelegate = OnComplete;
        Self->LoginPollCount = 0;
        Self->PendingLoginUrl = Self->AuthBase + TEXT("/discord/login.php?session=") + FGMICloudProtocol::PercentEncode(SessionToken);
        FPlatformProcess::LaunchURL(*Self->PendingLoginUrl, nullptr, nullptr);

        UWorld* World = Self->GetGameInstance() ? Self->GetGameInstance()->GetWorld() : nullptr;
        if (World == nullptr)
        {
            OnComplete.ExecuteIfBound(MakeError(TEXT("LoginError"), TEXT("No world available for login polling.")));
            return;
        }
        World->GetTimerManager().SetTimer(Self->LoginPollTimer, Self, &UGMICloudSubsystem::PollLogin, 3.0f, true);
    });

    Request->ProcessRequest();
}

void UGMICloudSubsystem::PollLogin()
{
    if (!IsConfigured() || PendingSession.IsEmpty() || bLoginPollInFlight)
    {
        return;
    }

    ++LoginPollCount;
    if (LoginPollCount > 60)
    {
        StopLoginPolling();
        PendingLoginDelegate.ExecuteIfBound(MakeError(TEXT("LoginTimeout"), TEXT("Login was not completed within 3 minutes.")));
        PendingLoginDelegate = FGMICloudResponseDelegate();
        return;
    }

    bLoginPollInFlight = true;
    const FString Url = AuthBase + TEXT("/check-session.php?session=") + FGMICloudProtocol::PercentEncode(PendingSession);
    TSharedRef<IHttpRequest, ESPMode::ThreadSafe> Request = MakeRequest(Url, TEXT("GET"), FString(), FString());
    TWeakObjectPtr<UGMICloudSubsystem> WeakThis(this);

    Request->OnProcessRequestComplete().BindLambda([WeakThis](FHttpRequestPtr, FHttpResponsePtr Response, bool bConnected)
    {
        if (!WeakThis.IsValid())
        {
            return;
        }
        UGMICloudSubsystem* Self = WeakThis.Get();
        Self->bLoginPollInFlight = false;

        const int32 Status = Response.IsValid() ? Response->GetResponseCode() : 0;
        const FGMICloudResponse Result = Self->BuildResponse(
            Status,
            ResponseText(Response),
            bConnected && Response.IsValid(),
            Response.IsValid() ? FString() : TEXT("Network error"));

        if (!Result.bSuccess)
        {
            if (!Result.bRetryable)
            {
                Self->StopLoginPolling();
                Self->PendingLoginDelegate.ExecuteIfBound(Result);
                Self->PendingLoginDelegate = FGMICloudResponseDelegate();
            }
            return;
        }

        TSharedPtr<FJsonObject> Json;
        if (!ParseJsonObject(Result.Body, Json))
        {
            return;
        }

        bool bLogged = false;
        Json->TryGetBoolField(TEXT("logged"), bLogged);
        if (!bLogged)
        {
            return;
        }

        FString NewToken;
        FString NewUsername;
        double NewUserId = 0.0;
        Json->TryGetStringField(TEXT("token"), NewToken);
        Json->TryGetStringField(TEXT("username"), NewUsername);
        Json->TryGetNumberField(TEXT("user_id"), NewUserId);
        if (NewToken.IsEmpty())
        {
            return;
        }

        Self->Token = NewToken;
        Self->Username = NewUsername;
        Self->UserId = static_cast<int64>(NewUserId);
        Self->SavePlayer();
        Self->StopLoginPolling();
        Self->PendingLoginDelegate.ExecuteIfBound(Result);
        Self->PendingLoginDelegate = FGMICloudResponseDelegate();
    });

    Request->ProcessRequest();
}

void UGMICloudSubsystem::StopLoginPolling()
{
    if (UWorld* World = GetGameInstance() ? GetGameInstance()->GetWorld() : nullptr)
    {
        World->GetTimerManager().ClearTimer(LoginPollTimer);
    }
    LoginPollTimer.Invalidate();
    LoginPollCount = 0;
    PendingSession.Empty();
    bLoginPollInFlight = false;
}

void UGMICloudSubsystem::ValidateToken(FGMICloudResponseDelegate OnComplete)
{
    if (!IsConfigured())
    {
        OnComplete.ExecuteIfBound(MakeError(TEXT("NotInitialized"), TEXT("Call Configure() first.")));
        return;
    }
    if (!IsLoggedIn())
    {
        OnComplete.ExecuteIfBound(MakeError(TEXT("NotLoggedIn"), TEXT("No saved player token.")));
        return;
    }

    const FString Url = AuthBase + TEXT("/check-token.php?token=") + FGMICloudProtocol::PercentEncode(Token) +
                        FString::Printf(TEXT("&game=%d"), GameId);
    TSharedRef<IHttpRequest, ESPMode::ThreadSafe> Request = MakeRequest(Url, TEXT("GET"), FString(), FString());
    TWeakObjectPtr<UGMICloudSubsystem> WeakThis(this);

    Request->OnProcessRequestComplete().BindLambda([WeakThis, OnComplete](FHttpRequestPtr, FHttpResponsePtr Response, bool bConnected)
    {
        if (!WeakThis.IsValid())
        {
            return;
        }
        UGMICloudSubsystem* Self = WeakThis.Get();
        const int32 Status = Response.IsValid() ? Response->GetResponseCode() : 0;
        const FGMICloudResponse Result = Self->BuildResponse(
            Status,
            ResponseText(Response),
            bConnected && Response.IsValid(),
            Response.IsValid() ? FString() : TEXT("Network error"));

        if (Result.bSuccess)
        {
            TSharedPtr<FJsonObject> Json;
            if (ParseJsonObject(Result.Body, Json))
            {
                bool bValid = false;
                bool bBanned = false;
                Json->TryGetBoolField(TEXT("valid"), bValid);
                Json->TryGetBoolField(TEXT("is_banned"), bBanned);
                if (bValid && !bBanned)
                {
                    FString NewToken;
                    FString NewUsername;
                    double NewUserId = 0.0;
                    Json->TryGetStringField(TEXT("token"), NewToken);
                    Json->TryGetStringField(TEXT("username"), NewUsername);
                    Json->TryGetNumberField(TEXT("user_id"), NewUserId);
                    if (!NewToken.IsEmpty())
                    {
                        Self->Token = NewToken;
                    }
                    Self->Username = NewUsername;
                    Self->UserId = static_cast<int64>(NewUserId);
                    Self->SavePlayer();
                }
                else
                {
                    Self->ClearPlayer();
                }
            }
        }

        OnComplete.ExecuteIfBound(Result);
    });

    Request->ProcessRequest();
}

void UGMICloudSubsystem::Logout(FGMICloudResponseDelegate OnComplete)
{
    const FString OldToken = Token;
    ClearPlayer();

    if (OldToken.IsEmpty())
    {
        FGMICloudResponse Result;
        Result.bSuccess = true;
        Result.StatusCode = 200;
        Result.Body = TEXT("{}");
        OnComplete.ExecuteIfBound(Result);
        return;
    }

    const FString Url = ApiBase + TEXT("/player-logout.php?token=") + FGMICloudProtocol::PercentEncode(OldToken);
    SendRequest(Url, TEXT("POST"), FString(), FString(), OnComplete);
}

void UGMICloudSubsystem::SendSyncBatch(const TArray<FGMICloudSyncOperation>& Operations, FGMICloudResponseDelegate OnComplete)
{
    if (!IsConfigured())
    {
        OnComplete.ExecuteIfBound(MakeError(TEXT("NotInitialized"), TEXT("Call Configure() first.")));
        return;
    }
    if (Operations.Num() == 0 || Operations.Num() > FGMICloudProtocol::MaxSyncBatch)
    {
        OnComplete.ExecuteIfBound(MakeError(TEXT("ValidationError"), TEXT("Send between 1 and 20 operations.")));
        return;
    }

    TArray<TSharedPtr<FJsonValue>> JsonOperations;
    for (const FGMICloudSyncOperation& Operation : Operations)
    {
        TSharedPtr<FJsonObject> Payload;
        if (!ParseJsonObject(Operation.PayloadJson, Payload))
        {
            OnComplete.ExecuteIfBound(MakeError(TEXT("ValidationError"), TEXT("PayloadJson is not a JSON object.")));
            return;
        }

        TSharedPtr<FJsonObject> JsonOperation = MakeShared<FJsonObject>();
        JsonOperation->SetStringField(TEXT("op_id"), Operation.OpId);
        JsonOperation->SetStringField(TEXT("type"), Operation.Type);
        JsonOperation->SetObjectField(TEXT("payload"), Payload);
        JsonOperations.Add(MakeShared<FJsonValueObject>(JsonOperation));
    }

    TSharedPtr<FJsonObject> Root = MakeShared<FJsonObject>();
    Root->SetArrayField(TEXT("operations"), JsonOperations);

    FString Body;
    TSharedRef<TJsonWriter<>> Writer = TJsonWriterFactory<>::Create(&Body);
    FJsonSerializer::Serialize(Root.ToSharedRef(), Writer);

    SendRequest(ApiBase + TEXT("/sync.php"), TEXT("POST"), Body, TEXT("application/json"), OnComplete);
}

void UGMICloudSubsystem::SendRequest(
    const FString& Url,
    const FString& Verb,
    const FString& Body,
    const FString& ContentType,
    FGMICloudResponseDelegate OnComplete)
{
    if (!IsConfigured())
    {
        OnComplete.ExecuteIfBound(MakeError(TEXT("NotInitialized"), TEXT("Call Configure() first.")));
        return;
    }

    TSharedRef<IHttpRequest, ESPMode::ThreadSafe> Request = MakeRequest(Url, Verb, Body, ContentType);
    TWeakObjectPtr<UGMICloudSubsystem> WeakThis(this);

    Request->OnProcessRequestComplete().BindLambda([WeakThis, OnComplete](FHttpRequestPtr, FHttpResponsePtr Response, bool bConnected)
    {
        if (!WeakThis.IsValid())
        {
            return;
        }

        const int32 Status = Response.IsValid() ? Response->GetResponseCode() : 0;
        const FGMICloudResponse Result = WeakThis->BuildResponse(
            Status,
            ResponseText(Response),
            bConnected && Response.IsValid(),
            Response.IsValid() ? FString() : TEXT("Network error"));
        OnComplete.ExecuteIfBound(Result);
    });

    Request->ProcessRequest();
}

FGMICloudResponse UGMICloudSubsystem::BuildResponse(
    int32 StatusCode,
    const FString& Body,
    bool bTransportOk,
    const FString& TransportError) const
{
    FGMICloudResponse Result;
    Result.StatusCode = StatusCode;
    Result.Body = Body;

    TSharedPtr<FJsonObject> Json;
    const bool bParsed = ParseJsonObject(Body, Json);

    int32 Reported = StatusCode;
    if (bParsed)
    {
        double Number = static_cast<double>(StatusCode);
        if (Json->TryGetNumberField(TEXT("status"), Number))
        {
            Reported = static_cast<int32>(Number);
        }
    }

    if (bTransportOk && StatusCode > 0 && StatusCode < 400 && Reported < 400 && bParsed)
    {
        Result.bSuccess = true;
        return Result;
    }

    if (bParsed)
    {
        Json->TryGetStringField(TEXT("code"), Result.ErrorCode);
        Json->TryGetStringField(TEXT("message"), Result.ErrorMessage);
    }

    if (Result.ErrorCode.IsEmpty())
    {
        Result.ErrorCode = bTransportOk ? TEXT("InvalidResponse") : TEXT("NetworkError");
    }
    if (Result.ErrorMessage.IsEmpty())
    {
        Result.ErrorMessage = TransportError.IsEmpty()
            ? FString::Printf(TEXT("Request failed with status %d."), StatusCode)
            : TransportError;
    }
    Result.bRetryable = IsRetryable(Result.ErrorCode, StatusCode);
    return Result;
}

bool UGMICloudSubsystem::IsRetryable(const FString& Code, int32 StatusCode)
{
    if (StatusCode == 429 || StatusCode >= 500)
    {
        return true;
    }
    return Code == TEXT("NetworkError") || Code == TEXT("RateLimitExceeded") || Code == TEXT("MaintenanceMode");
}

bool UGMICloudSubsystem::ParseJsonObject(const FString& Text, TSharedPtr<FJsonObject>& Out)
{
    if (Text.IsEmpty())
    {
        return false;
    }
    const TSharedRef<TJsonReader<>> Reader = TJsonReaderFactory<>::Create(Text);
    return FJsonSerializer::Deserialize(Reader, Out) && Out.IsValid();
}
