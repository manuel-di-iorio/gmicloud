class_name GmiCloudConfig
extends Resource

## Game credentials and environment used by GmiCloud.gmi_init_from_config().
## Save it as a .tres resource, but keep it out of public repositories.

@export var game_id: int = 0
@export var game_secret: String = ""
@export_enum("production", "localhost") var environment: String = "production"
